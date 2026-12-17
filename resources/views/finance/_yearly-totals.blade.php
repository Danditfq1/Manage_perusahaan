<section class="panel finance-year-panel" id="rekap-tahunan" aria-labelledby="finance-year-title">
    <div class="panel-heading panel-heading-wrap">
        <div>
            <h2 id="finance-year-title">Rekap tahunan</h2>
            <p class="muted">Pemasukan dan pengeluaran seluruh pencatatan per bulan.</p>
        </div>

        <form class="finance-year-form" method="GET" action="{{ route('finance.index') }}#rekap-tahunan">
            <input type="hidden" name="period" value="{{ $period }}">
            <input type="hidden" name="scope" value="{{ $scope }}">

            <div class="field">
                <label for="dashboard-year">Tahun</label>
                <input id="dashboard-year" name="year" type="number" min="1000" max="9999" step="1" value="{{ $selectedYear }}" required>
            </div>

            <button class="button button-secondary" type="submit">Tampilkan</button>
        </form>
    </div>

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
</section>

