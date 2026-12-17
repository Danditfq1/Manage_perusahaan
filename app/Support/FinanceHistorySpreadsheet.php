<?php

namespace App\Support;

use App\Models\FinanceTransaction;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class FinanceHistorySpreadsheet
{
    private const MONEY_FORMAT = '#,##0;[Red]-#,##0';

    public function write(iterable $transactions, array $data, array $snapshot): void
    {
        $book = new Spreadsheet;

        try {
            $book->getProperties()->setTitle('Riwayat transaksi Serajaya');
            $this->summarySheet($book->getActiveSheet(), $snapshot);
            $this->historySheet($book->createSheet(), $transactions, $data);
            $book->setActiveSheetIndex(0);

            (new Xlsx($book))->save('php://output');
        } finally {
            $book->disconnectWorksheets();
        }
    }

    private function summarySheet(Worksheet $sheet, array $snapshot): void
    {
        $sheet->setTitle('Ringkasan');
        $sheet->setShowGridlines(false);
        $sheet->getColumnDimension('A')->setWidth(35);
        $sheet->getColumnDimension('B')->setWidth(25);
        $sheet->mergeCells('A1:B1')->mergeCells('A2:B2');
        $sheet->setCellValue('A1', 'Ringkasan keuangan Serajaya');
        $sheet->setCellValue('A2', "Saldo per {$snapshot['dateLabel']}");
        $sheet->mergeCells('A3:B3');
        $sheet->setCellValue('A3', "Arus keuangan {$snapshot['periodLabel']}");
        $this->title($sheet, 'A1');

        $sheet->fromArray(['Ringkasan keseluruhan', 'Rupiah'], null, 'A4');
        $this->header($sheet, 'A4:B4');
        $rowNumber = 5;

        foreach ($snapshot['amounts'] as $label => $amount) {
            $sheet->setCellValue('A'.$rowNumber, $label);
            $sheet->setCellValue('B'.$rowNumber, $amount);
            if ($label === 'Total saldo') {
                $sheet->getStyle('A'.$rowNumber.':B'.$rowNumber)->getFont()->setBold(true);
            }
            $rowNumber++;
        }

        $sheet->getStyle('B5:B'.($rowNumber - 1))->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
    }

    private function historySheet(Worksheet $sheet, iterable $transactions, array $data): void
    {
        $sheet->setTitle('Riwayat');
        $sheet->setShowGridlines(false);
        $sheet->mergeCells('A1:I1')->mergeCells('A2:I2');
        $sheet->setCellValue('A1', 'Riwayat transaksi');
        $this->title($sheet, 'A1');

        $period = [$data['periodLabel']];
        foreach (['type' => 'typeLabels', 'scope' => 'scopeLabels'] as $filter => $labels) {
            if (isset($data['filters'][$filter])) {
                $period[] = $data[$labels][$data['filters'][$filter]];
            }
        }
        $sheet->setCellValue('A2', 'Periode riwayat: '.implode(' | ', $period));
        $sheet->fromArray([
            'Tanggal', 'Jenis', 'Kategori', 'Tujuan', 'Metode', 'Keterangan',
            'Nominal (Rp)', 'Dicatat oleh', 'Diubah oleh',
        ], null, 'A4');
        $this->header($sheet, 'A4:I4');
        $sheet->freezePane('A5');

        $widths = ['A' => 15, 'B' => 22, 'C' => 24, 'D' => 16, 'E' => 25, 'F' => 50, 'G' => 23, 'H' => 22, 'I' => 22];
        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $rowNumber = 5;
        foreach ($transactions as $transaction) {
            $this->transactionRow($sheet, $transaction, $data, $rowNumber++);
        }

        if ($rowNumber === 5) {
            $sheet->setCellValue('A5', 'Belum ada transaksi yang cocok.');
            $sheet->mergeCells('A5:I5');

            return;
        }

        $last = $rowNumber - 1;
        $sheet->setAutoFilter("A4:I{$last}");
        $sheet->getStyle("A5:A{$last}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->getStyle("G5:G{$last}")->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
        $sheet->getStyle("F5:F{$last}")->getAlignment()->setWrapText(true);
        $sheet->getStyle("A5:I{$last}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
    }

    private function transactionRow(Worksheet $sheet, FinanceTransaction $transaction, array $data, int $row): void
    {
        $methods = $data['methodLabels'];
        $method = $transaction->type === FinanceTransaction::TRANSFER
            ? $methods[$transaction->from_method].' → '.$methods[$transaction->to_method]
            : $methods[$transaction->method];

        $values = [
            'B' => $data['typeLabels'][$transaction->type],
            'C' => $transaction->category?->name,
            'D' => $data['scopeLabels'][$transaction->scope] ?? null,
            'E' => $method,
            'F' => $transaction->description,
            'H' => $transaction->user->name,
            'I' => $transaction->updatedBy?->name,
        ];

        foreach ($values as $column => $value) {
            if ($value !== null) {
                $sheet->setCellValueExplicit($column.$row, $value, DataType::TYPE_STRING);
            }
        }

        $amount = $transaction->type === FinanceTransaction::EXPENSE ? -$transaction->amount : $transaction->amount;
        $sheet->setCellValue('A'.$row, Date::PHPToExcel($transaction->transaction_date));
        $sheet->setCellValue('G'.$row, $amount);
    }

    private function title(Worksheet $sheet, string $cell): void
    {
        $sheet->getStyle($cell)->getFont()->setBold(true)->setSize(16)->getColor()->setARGB('FF123E37');
        $sheet->getRowDimension(1)->setRowHeight(26);
    }

    private function header(Worksheet $sheet, string $range): void
    {
        $style = $sheet->getStyle($range);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF124A42');
        $style->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getRowDimension(4)->setRowHeight(23);
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    }
}
