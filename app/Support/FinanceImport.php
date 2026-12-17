<?php

namespace App\Support;

use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use ZipArchive;

class FinanceImport
{
    public const HEADERS = [
        'ID Sumber', 'Tanggal', 'Jenis', 'Kategori', 'Keterangan', 'Nominal', 'Metode', 'Tujuan Pengeluaran',
    ];

    public const TYPES = [
        'pemasukan' => FinanceTransaction::INCOME,
        'pengeluaran' => FinanceTransaction::EXPENSE,
        'saldo awal' => FinanceTransaction::OPENING,
    ];

    private const MAX_ROWS = 1000;

    public function read(UploadedFile $file): array
    {
        $path = $file->getPathname();
        $this->checkArchive($path);
        $fileId = hash_file('sha256', $path);

        try {
            $reader = new Xlsx;
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly(['Impor', 'Perlu Tanggal']);

            $sheets = collect($reader->listWorksheetInfo($path))
                ->whereIn('worksheetName', ['Impor', 'Perlu Tanggal'])
                ->keyBy('worksheetName');

            if (! $sheets->has('Impor')
                || $sheets->sum(fn (array $sheet): int => max(0, $sheet['totalRows'] - 1)) > self::MAX_ROWS
                || $sheets->contains(fn (array $sheet): bool => $sheet['totalColumns'] !== count(self::HEADERS))) {
                $this->invalid('Gunakan sheet Impor dengan delapan kolom. Batasnya '.self::MAX_ROWS.' baris transaksi.');
            }

            $workbook = $reader->load($path);
        } catch (ReaderException) {
            $this->invalid('File Excel tidak dapat dibaca.');
        }

        try {
            $rows = [];
            foreach ($sheets as $title => $sheetInfo) {
                $sheet = $workbook->getSheetByName($title);
                if ($sheet === null || $this->cells($sheet, 1) !== self::HEADERS) {
                    $this->invalid("Judul kolom pada sheet {$title} tidak sesuai dengan format impor.");
                }

                for ($number = 2; $number <= $sheetInfo['totalRows']; $number++) {
                    $values = $this->cells($sheet, $number);
                    if (array_filter($values, fn (mixed $value): bool => $value !== null) === []) {
                        continue;
                    }

                    $id = $values[0] ?? 'excel-'.substr(hash('sha256', "{$fileId}|{$title}|{$number}"), 0, 40);
                    if (! is_string($id) || ! preg_match('/^[a-z0-9][a-z0-9._-]{0,79}$/D', $id)) {
                        $this->invalid("Sheet {$title}, baris {$number}: ID Sumber tidak valid.");
                    }
                    if (isset($rows[$id])) {
                        $this->invalid("Sheet {$title}, baris {$number}: ID Sumber muncul lebih dari sekali.");
                    }

                    $values[0] = $id;
                    $rows[$id] = $this->normalize($values);
                }
            }

            if ($rows === []) {
                $this->invalid('File ini belum berisi transaksi.');
            }

            return array_values($rows);
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    public function editRow(string $source, array $values): array
    {
        return $this->normalize([
            $source,
            $values['date'] ?? null,
            $values['type'] ?? null,
            $values['category'] ?? null,
            $values['description'] ?? null,
            $values['amount'] ?? null,
            $values['method'] ?? null,
            mb_strtolower($values['type'] ?? '') === 'pengeluaran' ? ($values['scope'] ?? null) : null,
        ]);
    }

    private function categoryFor(string $type, string $name): FinanceCategory
    {
        return FinanceCategory::firstOrCreate(['type' => $type, 'name' => $name]);
    }

    public function newRows(array $rows): array
    {
        $existing = FinanceTransaction::whereIn('import_source_id', array_column($rows, 'import_source_id'))
            ->pluck('import_source_id')
            ->flip();

        return array_values(array_filter(
            $rows,
            fn (array $row): bool => ! $existing->has($row['import_source_id']),
        ));
    }

    public function save(array $rows, int $userId): int
    {
        foreach ($rows as $row) {
            if (! empty($row['issues'])) {
                $this->invalid('Lengkapi baris yang perlu diperbaiki sebelum menyimpan impor.');
            }
        }

        return DB::transaction(function () use ($rows, $userId): int {
            $created = 0;
            $categoryIds = [];

            foreach ($this->newRows($rows) as $row) {
                $category = $row['category'];
                unset($row['category'], $row['issues']);
                $categoryId = null;

                if ($category !== null) {
                    $key = $row['type'].'|'.$category;
                    $categoryId = $categoryIds[$key] ??= $this->categoryFor($row['type'], $category)->id;
                }

                $transaction = FinanceTransaction::firstOrCreate(
                    ['import_source_id' => $row['import_source_id']],
                    [...$row, 'category_id' => $categoryId, 'user_id' => $userId],
                );

                $created += (int) $transaction->wasRecentlyCreated;
            }

            return $created;
        }, 3);
    }

    private function cells(Worksheet $sheet, int $number): array
    {
        $values = [];

        foreach (range('A', 'H') as $column) {
            $cell = $sheet->getCell($column.$number);
            $value = $cell->getValue();
            if ($cell->getDataType() === DataType::TYPE_FORMULA || ($value !== null && ! is_scalar($value))) {
                $this->invalid("Baris {$number}: gunakan nilai biasa, tanpa rumus.");
            }

            $values[] = is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value;
        }

        return $values;
    }

    private function normalize(array $values): array
    {
        [$id, $date, $kind, $category, $description, $amount, $method, $scope] = $values;
        $type = self::TYPES[mb_strtolower((string) $kind)] ?? null;
        $method = match (mb_strtolower((string) $method)) {
            'rekening', 'bca' => 'bank',
            'tunai', 'cash' => 'cash',
            default => null,
        };
        $scopeValue = match (mb_strtolower((string) $scope)) {
            'rumah' => 'household',
            'perusahaan' => 'company',
            default => null,
        };

        if (is_numeric($date) && (float) $date >= 1 && (float) $date <= 2958465) {
            $date = Date::excelToDateTimeObject((float) $date)->format('Y-m-d');
        }

        $issues = [];
        if (! is_string($date)
            || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
            || $date > today('Asia/Jakarta')->toDateString()) {
            $issues[] = 'Isi tanggal transaksi yang valid.';
            $date = null;
        }

        if ($type === null) {
            $issues[] = 'Pilih jenis transaksi.';
        }
        if ($method === null) {
            $issues[] = 'Pilih metode.';
        }
        if (! is_numeric($amount) || (float) $amount < 1 || (float) $amount > 9000000000000000 || (float) $amount !== (float) (int) $amount) {
            $issues[] = 'Isi nominal rupiah bulat yang valid.';
            $amount = null;
        }

        if ($category !== null && (! is_string($category) || mb_strlen($category) > 80)) {
            $issues[] = 'Periksa nama kategori.';
            $category = null;
        }
        if ($description !== null && (! is_string($description) || mb_strlen($description) > 1000)) {
            $issues[] = 'Periksa keterangan.';
            $description = is_string($description) ? mb_substr($description, 0, 1000) : null;
        }
        if ($scope !== null && ($type !== FinanceTransaction::EXPENSE || $scopeValue === null)) {
            $issues[] = 'Periksa tujuan pengeluaran.';
        }

        return [
            'import_source_id' => $id,
            'transaction_date' => $date,
            'type' => $type,
            'category' => $type === FinanceTransaction::OPENING ? null : $category,
            'description' => $description,
            'amount' => $amount === null ? null : (int) $amount,
            'method' => $method,
            'scope' => $type === null || $type === FinanceTransaction::EXPENSE ? $scopeValue : null,
            'issues' => $issues,
        ];
    }

    private function checkArchive(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            $this->invalid('File harus berupa Excel .xlsx yang valid.');
        }

        try {
            $size = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $file = $zip->statIndex($index);
                if ($file === false) {
                    $this->invalid('File Excel rusak.');
                }

                $size += $file['size'];
                if ($size > 20 * 1024 * 1024) {
                    $this->invalid('Ukuran isi file Excel terlalu besar.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['workbook' => $message]);
    }
}
