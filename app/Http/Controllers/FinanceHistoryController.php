<?php

namespace App\Http\Controllers;

use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Support\FinanceHistorySpreadsheet;
use App\Support\FinanceSummary;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceHistoryController extends Controller
{
    private const RANGES = [
        'day' => 'Hari',
        'week' => 'Minggu',
        'month' => 'Bulan',
        'year' => 'Tahun',
        'all' => 'Semua',
    ];

    private const TYPES = [
        'income' => 'Pemasukan',
        'expense' => 'Pengeluaran',
        'transfer' => 'Pemindahan saldo',
        'opening' => 'Saldo awal',
    ];

    private const SCOPES = [
        'household' => 'Rumah',
        'company' => 'Perusahaan',
    ];

    private const METHODS = [
        'cash' => 'Tunai',
        'bank' => 'Rekening',
    ];

    public function index(Request $request, FinanceSummary $summary): View
    {
        [$query, $data] = $this->history($request);

        return view('finance.history', [
            ...$data,
            'totalBalance' => array_sum($summary->balances()),
            'transactions' => $query->paginate(15)->appends($data['filters']),
            'newTransaction' => new FinanceTransaction(['transaction_date' => today()]),
            'categories' => FinanceCategory::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function pdf(Request $request, FinanceSummary $summary): Response
    {
        $months = $this->exportMonths($request);
        [$query, $data] = $this->history($request, $months);

        $pdf = new Dompdf(new Options([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
        ]));

        $pdf->setPaper('A4', 'landscape');
        $pdf->loadHtml(view('finance.history-pdf', [
            ...$data,
            'transactions' => $query->lazy(500),
            'snapshot' => $summary->currentSnapshot($months),
        ])->render());
        $pdf->render();

        $filename = 'riwayat-transaksi-serajaya';
        if ($months !== null) {
            $first = $months[0]->format('Y-m');
            $last = $months[1]->format('Y-m');
            $filename .= $first === $last ? '-'.$first : '-'.$first.'_sampai_'.$last;
        }

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}.pdf\"",
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function excel(Request $request, FinanceSummary $summary, FinanceHistorySpreadsheet $spreadsheet): StreamedResponse
    {
        $months = $this->exportMonths($request);
        [$query, $data] = $this->history($request, $months);
        $snapshot = $summary->currentSnapshot($months);

        return response()->streamDownload(
            fn () => $spreadsheet->write($query->lazy(500), $data, $snapshot),
            'riwayat-transaksi-serajaya.xlsx',
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store',
            ],
        );
    }

    /** @return array{CarbonImmutable, CarbonImmutable}|null */
    private function exportMonths(Request $request): ?array
    {
        $format = 'regex:/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D';
        $months = $request->validate([
            'start_month' => ['nullable', 'required_with:end_month', $format],
            'end_month' => ['nullable', $format],
        ], [
            'start_month.required_with' => 'Isi bulan awal sebelum memilih bulan akhir.',
            'start_month.regex' => 'Bulan awal tidak valid.',
            'end_month.regex' => 'Bulan akhir tidak valid.',
        ]);

        if (! isset($months['start_month'])) {
            return null;
        }

        $startMonth = $months['start_month'];
        $endMonth = $months['end_month'] ?? $startMonth;
        if ($endMonth < $startMonth) {
            throw ValidationException::withMessages(['end_month' => 'Bulan akhir tidak boleh sebelum bulan awal.']);
        }

        return [
            CarbonImmutable::createFromFormat('!Y-m', $startMonth, 'Asia/Jakarta'),
            CarbonImmutable::createFromFormat('!Y-m', $endMonth, 'Asia/Jakarta')->endOfMonth(),
        ];
    }

    /**
     * @param  array{CarbonImmutable, CarbonImmutable}|null  $exportMonths
     * @return array{Builder<FinanceTransaction>, array<string, mixed>}
     */
    private function history(Request $request, ?array $exportMonths = null): array
    {
        $input = $request->validate([
            'range' => ['nullable', Rule::in(array_keys(self::RANGES))],
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:0001-01-01'],
            'type' => ['nullable', Rule::in(array_keys(self::TYPES))],
            'scope' => ['nullable', Rule::in(array_keys(self::SCOPES))],
        ]);

        $range = $input['range'] ?? 'month';
        $date = isset($input['date'])
            ? CarbonImmutable::parse($input['date'], 'Asia/Jakarta')
            : CarbonImmutable::today('Asia/Jakarta');
        $filters = array_filter([
            'range' => $range,
            'date' => $range === 'all' ? null : $date->toDateString(),
            'type' => $input['type'] ?? null,
            'scope' => $input['scope'] ?? null,
        ]);

        [$start, $end] = $exportMonths ?? match ($range) {
            'day' => [$date, $date],
            'week' => [$date->startOfWeek(CarbonInterface::MONDAY), $date->endOfWeek(CarbonInterface::SUNDAY)],
            'month' => [$date->startOfMonth(), $date->endOfMonth()],
            'year' => [$date->startOfYear(), $date->endOfYear()],
            'all' => [null, null],
        };

        $query = FinanceTransaction::query()
            ->with(['category', 'user', 'updatedBy'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');

        if ($start !== null && $end !== null) {
            $query->where('transaction_date', '>=', $start->toDateString())
                ->where('transaction_date', '<', $end->addDay()->toDateString());
        }
        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (isset($filters['scope'])) {
            $query->where('scope', $filters['scope']);
        }

        $periodLabel = match (true) {
            $start === null => 'Seluruh periode',
            $start->isSameDay($end) => $start->translatedFormat('d F Y'),
            default => $start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y'),
        };

        return [$query, [
            'filters' => $filters,
            'periodLabel' => $periodLabel,
            'ranges' => self::RANGES,
            'typeLabels' => self::TYPES,
            'scopeLabels' => self::SCOPES,
            'methodLabels' => self::METHODS,
        ]];
    }
}
