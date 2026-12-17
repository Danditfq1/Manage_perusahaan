@extends('layouts.app')

@section('title', 'Dashboard HR')

@section('content')
    <div class="page-heading dashboard-hero">
        <div>
            <div class="eyebrow">HR</div>
            <h1>Dashboard HR</h1>
            <p class="muted">Jumlah karyawan dan estimasi kebutuhan gaji harian.</p>
        </div>
        <a class="button button-secondary" href="{{ route('hr.employees.index') }}">Data Karyawan</a>
    </div>

    <section class="balance-grid" aria-label="Ringkasan karyawan dan gaji">
        <article class="stat-card">
            <span class="stat-label">Jumlah karyawan</span>
            <strong class="stat-value">{{ number_format($employeeCount, 0, ',', '.') }} karyawan</strong>
        </article>

        <article class="stat-card">
            <span class="stat-label">Estimasi gaji per hari</span>
            <strong class="stat-value">Rp {{ number_format($dailyTotal, 0, ',', '.') }}</strong>
            <span class="stat-note">Total gaji pokok dari data karyawan.</span>
        </article>
    </section>

    <section class="panel history-filters" aria-labelledby="hr-paid-total">
        <div class="panel-heading panel-heading-wrap">
            <div>
                <h2 id="hr-paid-total">Gaji dibayar pada minggu pilihan</h2>
                <p class="muted">Rp {{ number_format($paidWeeklyTotal, 0, ',', '.') }}</p>
            </div>
            <a class="button button-secondary" href="{{ route('hr.payroll.index') }}">Buka penggajian</a>
        </div>
    </section>
    @include('hr._attendance')
@endsection

