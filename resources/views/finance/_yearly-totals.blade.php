<details class="panel finance-year-panel" id="rekap-tahunan">
    <summary class="finance-year-summary">
        <span class="finance-year-heading">
            <span class="eyebrow">RINCIAN TAHUNAN</span>
            <strong>Rekap tahunan · {{ $selectedYear }}</strong>
            <span class="muted">Pemasukan, pengeluaran, dan selisih setahun.</span>
        </span>
        <span class="finance-year-totals" aria-label="Total selama {{ $selectedYear }}">
            <span>
                <span>Pemasukan</span>
                <strong>Rp {{ number_format($yearlyTotals['totals']['income'], 0, ',', '.') }}</strong>
            </span>
            <span>
                <span>Pengeluaran</span>
                <strong>Rp {{ number_format($yearlyTotals['totals']['expense'], 0, ',', '.') }}</strong>
            </span>
            <span>
                <span>Selisih</span>
                <strong>Rp {{ number_format($yearlyTotals['totals']['difference'], 0, ',', '.') }}</strong>
            </span>
        </span>
        <span class="finance-year-toggle">
            <span class="sr-only">Tampilkan atau sembunyikan rincian tahunan</span>
            <span class="finance-year-toggle-icon" aria-hidden="true">⌄</span>
        </span>
    </summary>

    <div class="finance-year-content">
        <div class="table-wrap">
            <table class="data-table finance-year-table">
                <thead>
                    <tr>
                        <th scope="col">Bulan</th>
                        <th scope="col" class="text-right">Pemasukan</th>
                        <th scope="col" class="text-right">Pengeluaran</th>
                        <th scope="col" class="text-right">Selisih</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($yearlyTotals['months'] as $month)
                        <tr>
                            <td data-label="Bulan"><strong>{{ $month['label'] }}</strong></td>
                            <td data-label="Pemasukan" class="text-right">Rp {{ number_format($month['income'], 0, ',', '.') }}</td>
                            <td data-label="Pengeluaran" class="text-right">Rp {{ number_format($month['expense'], 0, ',', '.') }}</td>
                            <td data-label="Selisih" @class(['text-right', 'stat-positive' => $month['difference'] > 0, 'stat-negative' => $month['difference'] < 0])>
                                <strong>Rp {{ number_format($month['difference'], 0, ',', '.') }}</strong>
                            </td>
                        </tr>
                    @endforeach
                </tbody>

                <tfoot>
                    <tr>
                        <td data-label="Tahun"><strong>Total {{ $selectedYear }}</strong></td>
                        <td data-label="Pemasukan" class="text-right">Rp {{ number_format($yearlyTotals['totals']['income'], 0, ',', '.') }}</td>
                        <td data-label="Pengeluaran" class="text-right">Rp {{ number_format($yearlyTotals['totals']['expense'], 0, ',', '.') }}</td>
                        <td data-label="Selisih" class="text-right">Rp {{ number_format($yearlyTotals['totals']['difference'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</details>
