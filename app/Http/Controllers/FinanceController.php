<?php

namespace App\Http\Controllers;

use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Support\FinanceSummary;
use App\Support\TransactionProof;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FinanceController extends Controller
{
    private const METHODS = ['cash', 'bank'];

    public function index(Request $request, FinanceSummary $summary): View
    {
        $filters = $request->validate([
            'period' => ['nullable', 'regex:/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D'],
            'scope' => ['nullable', Rule::in(['all', 'household', 'company'])],
            'year' => ['nullable', 'integer', 'between:1000,9999'],
        ]);

        $month = isset($filters['period'])
            ? CarbonImmutable::createFromFormat('!Y-m', $filters['period'], 'Asia/Jakarta')
            : CarbonImmutable::now('Asia/Jakarta')->startOfMonth();
        $previousMonth = $month->subMonth();
        $selectedYear = (int) ($filters['year'] ?? CarbonImmutable::now('Asia/Jakarta')->year);
        $year = CarbonImmutable::create($selectedYear, 1, 1, 0, 0, 0, 'Asia/Jakarta');
        $scope = $filters['scope'] ?? 'all';
        $scopeLabels = ['all' => 'Semua', 'household' => 'Rumah', 'company' => 'Perusahaan'];

        $current = $summary->monthlyTotals($month);
        $previous = $summary->monthlyTotals($previousMonth);
        $expenseKey = $scope === 'all' ? 'expense' : $scope;

        return view('finance.index', [
            'period' => $month->format('Y-m'),
            'periodLabel' => $month->locale('id')->translatedFormat('F Y'),
            'previousPeriodLabel' => $previousMonth->locale('id')->translatedFormat('F Y'),
            'scope' => $scope,
            'scopeLabels' => $scopeLabels,
            'trends' => [
                [
                    'label' => 'Pemasukan',
                    'scope' => 'Semua pemasukan',
                    'current' => $current['income'],
                    'previous' => $previous['income'],
                ],
                [
                    'label' => 'Pengeluaran',
                    'scope' => $scopeLabels[$scope],
                    'current' => $current[$expenseKey],
                    'previous' => $previous[$expenseKey],
                ],
            ],
            'companyExpenseTotal' => $current['company'],
            'householdExpenseTotal' => $current['household'],
            'balances' => $summary->balances(),
            'selectedYear' => $selectedYear,
            'yearlyTotals' => $summary->yearlyTotals($year),
        ]);
    }

    public function create(Request $request): View
    {
        $fromHistory = $request->query('from') === 'history';

        return view('finance.create', [
            ...$this->newTransactionForm(),
            'transactionOrigin' => $fromHistory ? 'history' : null,
            'cancelRoute' => $fromHistory ? 'finance.history' : 'finance.index',
        ]);
    }

    private function newTransactionForm(): array
    {
        return [
            'transaction' => new FinanceTransaction(['transaction_date' => today()]),
            'categories' => FinanceCategory::query()->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    public function store(Request $request, TransactionProof $proofs): RedirectResponse
    {
        $this->normalizeAmount($request);
        $data = $request->validate($this->rules($request));
        $this->ensureDifferentTransferMethods($data);

        $attributes = $this->transactionAttributes($data, $request);
        if ($request->hasFile('proof')) {
            $attributes['proof_path'] = $proofs->store($request->file('proof'));
        }

        try {
            FinanceTransaction::create($attributes);
        } catch (Throwable $exception) {
            $this->deleteProof($attributes['proof_path'] ?? null);

            throw $exception;
        }

        if ($request->input('transaction_origin') === 'history') {
            return redirect($this->historyForDate($data['transaction_date']))
                ->with('success', 'Transaksi berhasil dicatat.');
        }

        return redirect()->route('finance.index')->with('success', 'Transaksi berhasil dicatat.');
    }

    public function edit(FinanceTransaction $transaction): View
    {
        return view('finance.edit', [
            'transaction' => $transaction,
            'cancelUrl' => $this->historyForDate($transaction->transaction_date->toDateString()),
            'categories' => FinanceCategory::query()
                ->where('is_active', true)
                ->orWhereKey($transaction->category_id)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(Request $request, FinanceTransaction $transaction, TransactionProof $proofs): RedirectResponse
    {
        $this->normalizeAmount($request);
        $data = $request->validate($this->rules($request, $transaction));
        $this->ensureDifferentTransferMethods($data);

        $attributes = $this->transactionAttributes($data, $request, true);
        if ($request->hasFile('proof')) {
            $attributes['proof_path'] = $proofs->store($request->file('proof'));
        }

        try {
            $previousProof = DB::transaction(function () use ($transaction, $attributes): ?string {
                $current = FinanceTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
                $previousProof = isset($attributes['proof_path']) ? $current->proof_path : null;
                $current->update($attributes);

                return $previousProof;
            });
        } catch (Throwable $exception) {
            $this->deleteProof($attributes['proof_path'] ?? null);

            throw $exception;
        }
        $this->deleteProof($previousProof);

        return redirect($this->historyForDate($data['transaction_date']))
            ->with('success', 'Transaksi berhasil diperbarui.');
    }

    private function historyForDate(string $date): string
    {
        return route('finance.history', [
            'range' => 'month',
            'date' => CarbonImmutable::parse($date)->toDateString(),
        ]);
    }

    public function proof(FinanceTransaction $transaction): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($transaction->proof_path && $disk->exists($transaction->proof_path), 404);

        $extension = pathinfo($transaction->proof_path, PATHINFO_EXTENSION);

        return $disk->download($transaction->proof_path, "bukti-{$transaction->id}.{$extension}", [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function deleteProof(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }

    private function normalizeAmount(Request $request): void
    {
        $amount = $request->input('amount');
        if (is_string($amount) && preg_match('/\A(?:[0-9]+|[0-9]{1,3}(?:\.[0-9]{3})+)\z/', $amount)) {
            $digits = ltrim(str_replace('.', '', $amount), '0');
            $request->merge(['amount' => $digits === '' ? '0' : $digits]);
        }
    }

    private function rules(Request $request, ?FinanceTransaction $transaction = null): array
    {
        $type = $request->input('type');

        return [
            'type' => ['required', Rule::in(['income', 'expense', 'transfer', 'opening'])],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'min:1', 'max:9000000000000000'],
            'category_id' => [
                Rule::requiredIf(in_array($type, ['income', 'expense'], true)),
                'nullable',
                'integer',
                Rule::exists('finance_categories', 'id')->where(
                    fn ($query) => $query->where('type', $type)->where(
                        fn ($categoryQuery) => $categoryQuery->where('is_active', true)
                            ->when($transaction?->category_id, fn ($categoryQuery, int $id) => $categoryQuery->orWhere('id', $id)),
                    ),
                ),
            ],
            'scope' => [
                Rule::requiredIf($type === 'expense'),
                'nullable',
                Rule::in(['company', 'household']),
            ],
            'method' => [
                Rule::requiredIf(in_array($type, ['income', 'expense', 'opening'], true)),
                'nullable',
                Rule::in(self::METHODS),
            ],
            'from_method' => [
                Rule::requiredIf($type === 'transfer'),
                'nullable',
                Rule::in(self::METHODS),
            ],
            'to_method' => [
                Rule::requiredIf($type === 'transfer'),
                'nullable',
                Rule::in(self::METHODS),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'proof' => ['bail', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=6000,max_height=6000'],
        ];
    }

    private function ensureDifferentTransferMethods(array $data): void
    {
        if ($data['type'] === 'transfer' && $data['from_method'] === $data['to_method']) {
            throw ValidationException::withMessages([
                'to_method' => 'Metode tujuan harus berbeda dari metode asal.',
            ]);
        }
    }

    private function transactionAttributes(array $data, Request $request, bool $isUpdate = false): array
    {
        $attributes = [
            'transaction_date' => $data['transaction_date'],
            'type' => $data['type'],
            'scope' => $data['type'] === 'expense' ? $data['scope'] : null,
            'category_id' => in_array($data['type'], ['income', 'expense'], true) ? $data['category_id'] : null,
            'amount' => $data['amount'],
            'method' => in_array($data['type'], ['income', 'expense', 'opening'], true) ? $data['method'] : null,
            'from_method' => $data['type'] === 'transfer' ? $data['from_method'] : null,
            'to_method' => $data['type'] === 'transfer' ? $data['to_method'] : null,
            'description' => $data['description'] ?? null,
        ];

        if ($isUpdate) {
            $attributes['updated_by'] = $request->user()->id;
        } else {
            $attributes['user_id'] = $request->user()->id;
        }

        return $attributes;
    }
}
