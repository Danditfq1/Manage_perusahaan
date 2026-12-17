<?php

namespace App\Http\Controllers;

use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Support\FinanceImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FinanceImportController extends Controller
{
    private const SESSION_KEY = 'finance_import_preview';

    private const PAGE_SIZE = 25;

    private const TYPE_LABELS = [
        'income' => 'Pemasukan',
        'expense' => 'Pengeluaran',
        'opening' => 'Saldo awal',
    ];

    private const METHOD_LABELS = [
        'bank' => 'Rekening',
        'cash' => 'Tunai',
    ];

    private const SCOPE_LABELS = [
        'household' => 'Rumah',
        'company' => 'Perusahaan',
    ];

    public function index(Request $request): View
    {
        $preview = $this->draft($request);
        if ($preview === null) {
            return view('finance.import');
        }

        $rows = collect($preview['rows']);
        [$pending, $ready] = $rows->partition(fn (array $row): bool => ! empty($row['issues']));
        $page = $this->page($request, $rows->count());
        $transactions = new LengthAwarePaginator(
            $rows->forPage($page, self::PAGE_SIZE)->values(),
            $rows->count(),
            self::PAGE_SIZE,
            $page,
            ['path' => route('finance.import.index')],
        );

        return view('finance.import', [
            ...$this->labels(),
            'token' => $preview['token'],
            'duplicateCount' => $preview['duplicate_count'] ?? 0,
            'pendingCount' => $pending->count(),
            'firstPendingPage' => $pending->isNotEmpty() ? intdiv($pending->keys()->first(), self::PAGE_SIZE) + 1 : null,
            'totals' => $ready->groupBy('type')->map(fn ($items) => $items->sum('amount')),
            'bankChange' => $ready->where('method', 'bank')->sum(
                fn (array $row): int => $row['type'] === FinanceTransaction::EXPENSE ? -$row['amount'] : $row['amount'],
            ),
            'transactions' => $transactions,
        ]);
    }

    public function preview(Request $request, FinanceImport $import): RedirectResponse
    {
        $request->validate([
            'workbook' => ['required', 'file', 'extensions:xlsx', 'max:2048'],
        ], [
            'workbook.required' => 'Pilih file Excel untuk diimpor.',
            'workbook.extensions' => 'Gunakan file Excel .xlsx.',
            'workbook.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        $rows = $import->read($request->file('workbook'));
        $newRows = $import->newRows($rows);
        $request->session()->put(self::SESSION_KEY, [
            'token' => Str::random(40),
            'user_id' => $request->user()->id,
            'rows' => $newRows,
            'duplicate_count' => count($rows) - count($newRows),
        ]);

        return redirect()->route('finance.import.index');
    }

    public function edit(Request $request, string $source): View
    {
        $preview = $this->draft($request);
        abort_if($preview === null, 404);
        $index = $this->rowIndex($preview, $source);

        return view('finance.import-edit', [
            ...$this->labels(),
            'token' => $preview['token'],
            'row' => $preview['rows'][$index],
            'categoryOptions' => $this->categoryOptions($preview['rows']),
            'page' => $this->page($request, count($preview['rows'])),
        ]);
    }

    public function update(Request $request, string $source, FinanceImport $import): RedirectResponse
    {
        $preview = $this->confirmedDraft($request);
        $index = $this->rowIndex($preview, $source);
        $data = $request->validate([
            'date' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
            'category' => ['nullable', 'string', 'max:80'],
            'new_category' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'amount' => ['nullable', 'integer', 'between:1,9000000000000000'],
            'method' => ['nullable', 'string'],
            'scope' => ['nullable', 'string'],
        ], [
            'category.max' => 'Kategori maksimal 80 karakter.',
            'new_category.max' => 'Nama kategori baru maksimal 80 karakter.',
            'description.max' => 'Keterangan maksimal 1.000 karakter.',
            'amount.integer' => 'Nominal harus berupa rupiah bulat.',
            'amount.between' => 'Nominal harus antara 1 dan 9.000.000.000.000.000 rupiah.',
        ]);

        $data['category'] = $data['new_category'] ?? $data['category'] ?? null;
        $preview['rows'][$index] = $import->editRow($source, $data);
        $request->session()->put(self::SESSION_KEY, $preview);

        return redirect()->route('finance.import.index', ['page' => $this->page($request, count($preview['rows']))])
            ->with('success', 'Perubahan disimpan di pratinjau.');
    }

    public function store(Request $request, FinanceImport $import): RedirectResponse
    {
        $preview = $this->confirmedDraft($request);
        $count = $import->save($preview['rows'], $request->user()->id);
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('finance.history', ['range' => 'all'])
            ->with('success', "{$count} transaksi berhasil diimpor.");
    }

    public function discard(Request $request): RedirectResponse
    {
        $this->confirmedDraft($request);
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('finance.import.index')->with('success', 'Draf impor dibuang.');
    }

    private function draft(Request $request): ?array
    {
        $preview = $request->session()->get(self::SESSION_KEY);

        return ($preview['user_id'] ?? null) === $request->user()->id ? $preview : null;
    }

    private function confirmedDraft(Request $request): array
    {
        $data = $request->validate(['token' => ['required', 'string', 'size:40']]);
        $preview = $this->draft($request);

        if ($preview === null || ! hash_equals($preview['token'], $data['token'])) {
            throw ValidationException::withMessages(['workbook' => 'Pratinjau sudah tidak berlaku. Unggah ulang file Excel.']);
        }

        return $preview;
    }

    private function rowIndex(array $preview, string $source): int
    {
        $index = array_search($source, array_column($preview['rows'], 'import_source_id'), true);
        abort_if($index === false, 404);

        return $index;
    }

    private function page(Request $request, int $count): int
    {
        $lastPage = (int) ceil($count / self::PAGE_SIZE);

        return max(1, min($lastPage, $request->integer('page', 1)));
    }

    private function categoryOptions(array $rows): array
    {
        $saved = FinanceCategory::query()->where('is_active', true)->get(['type', 'name']);
        $pending = collect($rows)->whereIn('type', ['expense', 'income'])->whereNotNull('category')->map(fn (array $row): array => [
            'type' => $row['type'],
            'name' => $row['category'],
        ]);

        return $saved->toBase()->concat($pending)->groupBy('type')
            ->map(fn ($categories) => $categories->pluck('name')->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all())
            ->all();
    }

    private function labels(): array
    {
        return [
            'typeLabels' => self::TYPE_LABELS,
            'methodLabels' => self::METHOD_LABELS,
            'scopeLabels' => self::SCOPE_LABELS,
        ];
    }
}
