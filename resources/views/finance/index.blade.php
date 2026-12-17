@extends('layouts.app')

@section('title', 'Dashboard keuangan')

@section('content')
    <div class="page-heading dashboard-hero">
        <div>
            <div class="eyebrow">PENGELOLAAN KEUANGAN</div>
            <h1>Dashboard keuangan</h1>
            <p class="muted">Pantau saldo tunai, rekening, dan perubahan arus keuangan setiap bulan.</p>
        </div>
    </div>

    <section class="balance-grid" aria-label="Saldo terkini">
        <article class="balance-card balance-card-dark">
            <div class="balance-top">
                <span class="balance-icon" aria-hidden="true">↗</span>
                <span>POSISI SEKARANG</span>
            </div>
            <span class="balance-label">Uang tunai</span>
            <strong class="balance-value">Rp {{ number_format($balances['cash'], 0, ',', '.') }}</strong>
            <span class="balance-foot">Saldo berjalan · seluruh pencatatan</span>
        </article>

        <article class="balance-card balance-card-light">
            <div class="balance-top">
                <span class="balance-icon" aria-hidden="true">▤</span>
                <span>POSISI SEKARANG</span>
            </div>
            <span class="balance-label">Rekening</span>
            <strong class="balance-value">Rp {{ number_format($balances['bank'], 0, ',', '.') }}</strong>
            <span class="balance-foot">Saldo berjalan · seluruh pencatatan</span>
        </article>
    </section>

    <section class="panel history-filters" aria-labelledby="finance-period-title">
        <div class="panel-heading">
            <div>
                <h2 id="finance-period-title">Perbandingan bulanan</h2>
                <p class="muted">{{ $periodLabel }} dibanding {{ $previousPeriodLabel }}</p>
            </div>

            <form class="finance-period-form" method="GET" action="{{ route('finance.index') }}">
                <input type="hidden" name="year" value="{{ $selectedYear }}">
                <div class="field">
                    <label for="dashboard-period">Bulan</label>
                    <input id="dashboard-period" name="period" type="month" value="{{ $period }}" required>
                </div>

                <div class="field">
                    <label for="dashboard-scope">Pengeluaran</label>
                    <select id="dashboard-scope" name="scope">
                        @foreach ($scopeLabels as $value => $label)
                            <option value="{{ $value }}" @selected($scope === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <button class="button button-primary" type="submit">Terapkan</button>
            </form>
        </div>
    </section>

    <section class="balance-grid finance-trend-grid" aria-label="Perubahan pemasukan dan pengeluaran">
        @foreach ($trends as $trend)
            @php
                $change = $trend['current'] - $trend['previous'];
                $direction = $change <=> 0;
                $directionLabel = [1 => 'Naik', 0 => 'Tetap', -1 => 'Turun'][$direction];
                $percent = $trend['previous'] > 0 ? abs($change) / $trend['previous'] * 100 : null;
                $favorable = $trend['label'] === 'Pemasukan' ? $direction > 0 : $direction < 0;
            @endphp

            <article class="stat-card finance-trend-card">
                <div class="finance-trend-heading">
                    <h3>{{ $trend['label'] }}</h3>
                    <span class="muted">{{ $trend['scope'] }}</span>
                </div>

                <strong class="stat-value">Rp {{ number_format($trend['current'], 0, ',', '.') }}</strong>

                <div class="finance-trend-detail">
                    <span @class([
                        'finance-trend-change',
                        'stat-positive' => $direction !== 0 && $favorable,
                        'stat-negative' => $direction !== 0 && ! $favorable,
                        'stat-neutral' => $direction === 0,
                    ])>
                        {{ $directionLabel }}
                        @if ($direction !== 0)
                            Rp {{ number_format(abs($change), 0, ',', '.') }}
                            @if ($percent !== null)
                                ({{ number_format($percent, 1, ',', '.') }}%)
                            @endif
                        @endif
                    </span>
                    <span class="stat-note">
                        {{ $previousPeriodLabel }} · Rp {{ number_format($trend['previous'], 0, ',', '.') }}
                    </span>
                </div>
            </article>
        @endforeach
    </section>

    <section class="balance-grid" aria-label="Rincian pengeluaran bulan pilihan">
        <article class="stat-card">
            <span class="stat-label">Pengeluaran perusahaan</span>
            <strong class="stat-value">Rp {{ number_format($companyExpenseTotal, 0, ',', '.') }}</strong>
            <span class="stat-note">{{ $periodLabel }}</span>
        </article>

        <article class="stat-card">
            <span class="stat-label">Pengeluaran rumah</span>
            <strong class="stat-value">Rp {{ number_format($householdExpenseTotal, 0, ',', '.') }}</strong>
            <span class="stat-note">{{ $periodLabel }}</span>
        </article>
    </section>

    <p class="ledger-note">
        Pemindahan saldo dan saldo awal memengaruhi saldo. Perbandingan bulanan memakai transaksi pemasukan dan pengeluaran.
    </p>
    @include('finance._yearly-totals')
@endsection

