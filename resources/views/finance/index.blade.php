@extends('layouts.app')

@section('title', 'Dashboard keuangan')

@section('content')
    <div class="finance-dashboard">
        <header class="page-heading dashboard-hero finance-dashboard-heading">
            <div>
                <div class="eyebrow">KEUANGAN</div>
                <h1>Ringkasan keuangan</h1>
                <p class="muted">Saldo terkini dan arus keuangan {{ $periodLabel }}.</p>
            </div>
            <div class="stat-card history-balance">
                <span class="stat-label">Saldo keseluruhan</span>
                <strong class="stat-value">Rp {{ number_format($balances['cash'] + $balances['bank'], 0, ',', '.') }}</strong>
                <span class="stat-note">Tunai dan rekening</span>
            </div>
        </header>

        <section class="panel finance-overview-panel" aria-label="Ringkasan keuangan">
            <div class="panel-heading panel-heading-wrap finance-filter-panel">
            <div class="finance-filter-copy">
                <span class="finance-filter-icon" aria-hidden="true">◷</span>
                <div>
                    <h2 id="finance-period-title">Periode laporan</h2>
                    <p>{{ $periodLabel }} dibanding {{ $previousPeriodLabel }}</p>
                </div>
            </div>

            <form class="finance-period-form" method="GET" action="{{ route('finance.index') }}">
                <input type="hidden" name="year" value="{{ $selectedYear }}">
                <label class="sr-only" for="dashboard-period">Bulan laporan</label>
                <input id="dashboard-period" name="period" type="month" value="{{ $period }}" required>
                <label class="sr-only" for="dashboard-scope">Jenis pengeluaran yang dibandingkan</label>
                <select id="dashboard-scope" name="scope">
                    @foreach ($scopeLabels as $value => $label)
                        <option value="{{ $value }}" @selected($scope === $value)>
                            {{ $value === 'all' ? 'Semua pengeluaran' : 'Pengeluaran '.strtolower($label) }}
                        </option>
                    @endforeach
                </select>
                <button class="button button-primary" type="submit">Tampilkan</button>
            </form>
            </div>

            <div class="finance-overview-content">
        <section class="finance-dashboard-section" aria-labelledby="finance-balance-heading">
            <div class="finance-section-heading">
                <h2 id="finance-balance-heading">Posisi saldo</h2>
                <span>Saldo berjalan dari seluruh pencatatan</span>
            </div>

            <div class="finance-balance-grid">
                <article class="finance-balance-card finance-balance-card-cash">
                    <span class="finance-card-icon" aria-hidden="true">▤</span>
                    <div class="finance-card-content">
                        <span class="finance-card-label">Uang tunai</span>
                        <strong>Rp {{ number_format($balances['cash'], 0, ',', '.') }}</strong>
                    </div>
                    <span class="finance-balance-caption">Kas</span>
                </article>

                <article class="finance-balance-card finance-balance-card-bank">
                    <span class="finance-card-icon" aria-hidden="true">▣</span>
                    <div class="finance-card-content">
                        <span class="finance-card-label">Rekening</span>
                        <strong>Rp {{ number_format($balances['bank'], 0, ',', '.') }}</strong>
                    </div>
                    <span class="finance-balance-caption">Bank</span>
                </article>
            </div>
        </section>

        <section class="finance-dashboard-section" aria-labelledby="finance-month-heading">
            <div class="finance-section-heading">
                <h2 id="finance-month-heading">Arus masuk & keluar</h2>
                <span>{{ $periodLabel }}</span>
            </div>

            <div class="finance-metrics-grid">
                @foreach ($trends as $trend)
                    @php
                        $change = $trend['current'] - $trend['previous'];
                        $direction = $change <=> 0;
                        $directionLabel = [1 => 'Naik', 0 => 'Tetap', -1 => 'Turun'][$direction];
                        $percent = $trend['previous'] > 0 ? abs($change) / $trend['previous'] * 100 : null;
                        $favorable = $trend['label'] === 'Pemasukan' ? $direction > 0 : $direction < 0;
                    @endphp

                    <article @class([
                        'finance-metric-card',
                        'finance-metric-income' => $trend['label'] === 'Pemasukan',
                        'finance-metric-expense' => $trend['label'] === 'Pengeluaran',
                    ])>
                        <div class="finance-metric-heading">
                            <span class="finance-metric-icon" aria-hidden="true">
                                {{ $trend['label'] === 'Pemasukan' ? '↗' : '↘' }}
                            </span>
                            <span class="finance-card-label">{{ $trend['label'] }}</span>
                        </div>
                        <strong class="finance-metric-value">Rp {{ number_format($trend['current'], 0, ',', '.') }}</strong>
                        @if ($trend['label'] === 'Pengeluaran')
                            <span class="finance-metric-scope">
                                {{ $trend['scope'] === 'Semua' ? 'Semua pengeluaran' : 'Pengeluaran '.$trend['scope'] }}
                            </span>
                        @endif
                        <div class="finance-metric-comparison">
                            <span @class([
                                'finance-trend-change',
                                'stat-positive' => $direction !== 0 && $favorable,
                                'stat-negative' => $direction !== 0 && ! $favorable,
                                'stat-neutral' => $direction === 0,
                            ])>
                                @if ($direction !== 0)
                                    <span aria-hidden="true">{{ $direction > 0 ? '↑' : '↓' }}</span>
                                @endif
                                {{ $directionLabel }}
                                @if ($direction !== 0)
                                    Rp {{ number_format(abs($change), 0, ',', '.') }}
                                    @if ($percent !== null)
                                        ({{ number_format($percent, 1, ',', '.') }}%)
                                    @endif
                                @endif
                            </span>
                            <span class="finance-comparison-note">{{ $previousPeriodLabel }}</span>
                        </div>
                    </article>
                @endforeach

                <article class="finance-metric-card finance-metric-company">
                    <div class="finance-metric-heading">
                        <span class="finance-metric-icon" aria-hidden="true">⌂</span>
                        <span class="finance-card-label">Pengeluaran perusahaan</span>
                    </div>
                    <strong class="finance-metric-value">Rp {{ number_format($companyExpenseTotal, 0, ',', '.') }}</strong>
                    <span class="finance-metric-footer">{{ $periodLabel }}</span>
                </article>

                <article class="finance-metric-card finance-metric-household">
                    <div class="finance-metric-heading">
                        <span class="finance-metric-icon" aria-hidden="true">⌂</span>
                        <span class="finance-card-label">Pengeluaran rumah</span>
                    </div>
                    <strong class="finance-metric-value">Rp {{ number_format($householdExpenseTotal, 0, ',', '.') }}</strong>
                    <span class="finance-metric-footer">{{ $periodLabel }}</span>
                </article>
            </div>
        </section>

        @php
            $chartMaximum = max(1, (int) collect($yearlyTotals['months'])
                ->max(fn (array $month): int => max($month['income'], $month['expense'])));
        @endphp
        <section class="finance-dashboard-section" aria-labelledby="finance-chart-heading">
            <div class="finance-chart-card">
                <div class="finance-chart-header">
                    <div class="finance-chart-title">
                        <span class="eyebrow">TREN TAHUNAN</span>
                        <h2 id="finance-chart-heading">Pemasukan vs pengeluaran</h2>
                        <p class="muted">Perbandingan setiap bulan · {{ $selectedYear }}</p>
                    </div>

                    <form class="finance-chart-year-form" method="GET" action="{{ route('finance.index') }}">
                        <input type="hidden" name="period" value="{{ $period }}">
                        <input type="hidden" name="scope" value="{{ $scope }}">
                        <label class="sr-only" for="finance-chart-year">Tahun grafik</label>
                        <input id="finance-chart-year" name="year" type="number" min="1000" max="9999" step="1" value="{{ $selectedYear }}" required>
                        <button class="button button-secondary" type="submit">Lihat</button>
                    </form>
                </div>

                <div class="finance-chart-legend" aria-hidden="true">
                    <span><i class="finance-chart-dot finance-chart-dot-income"></i>Pemasukan</span>
                    <span><i class="finance-chart-dot finance-chart-dot-expense"></i>Pengeluaran</span>
                    <span class="finance-chart-scale">Skala maks. Rp {{ number_format($chartMaximum, 0, ',', '.') }}</span>
                </div>

                <div
                    class="finance-year-chart"
                    role="img"
                    aria-label="Grafik batang perbandingan pemasukan dan pengeluaran setiap bulan tahun {{ $selectedYear }}"
                >
                    <div class="finance-chart-grid" aria-hidden="true">
                        @foreach (range(0, 3) as $gridLine)
                            <span></span>
                        @endforeach
                    </div>
                    <div class="finance-chart-columns">
                        @foreach ($yearlyTotals['months'] as $month)
                            @php
                                $incomeHeight = $month['income'] > 0 ? max(2, $month['income'] / $chartMaximum * 100) : 0;
                                $expenseHeight = $month['expense'] > 0 ? max(2, $month['expense'] / $chartMaximum * 100) : 0;
                            @endphp
                            <div
                                class="finance-chart-month"
                                aria-label="{{ $month['label'] }}: pemasukan Rp {{ number_format($month['income'], 0, ',', '.') }}, pengeluaran Rp {{ number_format($month['expense'], 0, ',', '.') }}"
                                title="{{ $month['label'] }} · Masuk Rp {{ number_format($month['income'], 0, ',', '.') }} · Keluar Rp {{ number_format($month['expense'], 0, ',', '.') }}"
                            >
                                <span class="finance-chart-bars" aria-hidden="true">
                                    <i class="finance-chart-bar finance-chart-bar-income" style="height: {{ $incomeHeight }}%"></i>
                                    <i class="finance-chart-bar finance-chart-bar-expense" style="height: {{ $expenseHeight }}%"></i>
                                </span>
                                <span class="finance-chart-month-label">{{ mb_substr($month['label'], 0, 3) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <p class="finance-dashboard-note">
            Transfer dan saldo awal memengaruhi saldo, tetapi tidak dihitung sebagai pemasukan atau pengeluaran bulanan.
        </p>
            </div>
        </section>

        @include('finance._yearly-totals')
    </div>
@endsection
