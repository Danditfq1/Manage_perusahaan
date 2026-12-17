<?php

namespace App\Support;

use App\Models\FinanceTransaction;
use Carbon\CarbonImmutable;

class FinanceSummary
{
    public function balances(): array
    {
        return [
            'cash' => $this->balanceFor('cash'),
            'bank' => $this->balanceFor('bank'),
        ];
    }

    /** @param array{CarbonImmutable, CarbonImmutable}|null $exportMonths */
    public function currentSnapshot(?array $exportMonths = null): array
    {
        $today = CarbonImmutable::today('Asia/Jakarta')->locale('id');
        $balances = $this->balances();
        $first = $today->startOfMonth();
        $last = $today->endOfMonth();
        if ($exportMonths !== null) {
            [$first, $last] = $exportMonths;
        }

        $periodLabel = $first->locale('id')->translatedFormat('F Y');
        if (! $first->isSameMonth($last)) {
            $periodLabel .= ' – '.$last->locale('id')->translatedFormat('F Y');
        }

        $periodTotals = $this->periodTotals($first, $last->addDay()->startOfDay());

        return [
            'dateLabel' => $today->translatedFormat('d F Y'),
            'periodLabel' => $periodLabel,
            'amounts' => [
                'Saldo tunai' => $balances['cash'],
                'Saldo rekening' => $balances['bank'],
                'Total saldo' => array_sum($balances),
                'Pemasukan periode' => $periodTotals['income'],
                'Pengeluaran periode' => $periodTotals['expense'],
            ],
        ];
    }

    public function monthlyTotals(CarbonImmutable $month): array
    {
        return $this->periodTotals($month, $month->addMonth());
    }

    private function periodTotals(CarbonImmutable $start, CarbonImmutable $endExclusive): array
    {
        $groups = FinanceTransaction::query()
            ->whereIn('type', [FinanceTransaction::INCOME, FinanceTransaction::EXPENSE])
            ->where('transaction_date', '>=', $start->toDateString())
            ->where('transaction_date', '<', $endExclusive->toDateString())
            ->selectRaw('type, scope, SUM(amount) AS total')
            ->groupBy('type', 'scope')
            ->get();

        $expenses = $groups->where('type', FinanceTransaction::EXPENSE);

        return [
            'income' => (int) $groups->where('type', FinanceTransaction::INCOME)->sum('total'),
            'expense' => (int) $expenses->sum('total'),
            'household' => (int) $expenses->where('scope', 'household')->sum('total'),
            'company' => (int) $expenses->where('scope', 'company')->sum('total'),
        ];
    }

    public function yearlyTotals(CarbonImmutable $year): array
    {
        $year = $year->startOfYear()->locale('id');
        $income = FinanceTransaction::INCOME;
        $expense = FinanceTransaction::EXPENSE;
        $monthKey = 'SUBSTR(CAST(transaction_date AS TEXT), 1, 7)';

        $groups = FinanceTransaction::query()
            ->whereIn('type', [$income, $expense])
            ->where('transaction_date', '>=', $year->toDateString())
            ->where('transaction_date', '<', $year->addYear()->toDateString())
            ->selectRaw("{$monthKey} AS month_key, type, SUM(amount) AS total")
            ->groupByRaw("{$monthKey}, type")
            ->get()
            ->groupBy('month_key')
            ->map(fn ($rows) => $rows->pluck('total', 'type'));

        $months = [];
        $totals = ['income' => 0, 'expense' => 0, 'difference' => 0];

        foreach (range(0, 11) as $offset) {
            $month = $year->addMonths($offset);
            $group = $groups->get($month->format('Y-m'));
            $received = (int) ($group[$income] ?? 0);
            $spent = (int) ($group[$expense] ?? 0);

            $months[] = [
                'label' => $month->translatedFormat('F'),
                'income' => $received,
                'expense' => $spent,
                'difference' => $received - $spent,
            ];

            $totals['income'] += $received;
            $totals['expense'] += $spent;
        }

        $totals['difference'] = $totals['income'] - $totals['expense'];

        return ['months' => $months, 'totals' => $totals];
    }

    private function balanceFor(string $method): int
    {
        $query = FinanceTransaction::query();
        $income = (clone $query)->where('type', FinanceTransaction::INCOME)->where('method', $method)->sum('amount');
        $opening = (clone $query)->where('type', FinanceTransaction::OPENING)->where('method', $method)->sum('amount');
        $expense = (clone $query)->where('type', FinanceTransaction::EXPENSE)->where('method', $method)->sum('amount');
        $transfersIn = (clone $query)->where('type', FinanceTransaction::TRANSFER)->where('to_method', $method)->sum('amount');
        $transfersOut = (clone $query)->where('type', FinanceTransaction::TRANSFER)->where('from_method', $method)->sum('amount');

        return (int) ($income + $opening + $transfersIn - $expense - $transfersOut);
    }
}
