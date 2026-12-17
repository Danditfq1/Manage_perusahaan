@extends('layouts.app')

@section('title', 'Dashboard admin')

@section('content')
    <div class="page-heading dashboard-hero">
        <div>
            <div class="eyebrow">PANEL ADMIN</div>
            <h1>Ringkasan Serajaya</h1>
            <p class="muted">Ikhtisar akun internal dan kesiapan modul.</p>
        </div>
    </div>
    <section class="stat-grid stat-grid-three">
        <article class="stat-card">
            <span class="stat-label">Akun staff</span>
            <strong class="stat-value">{{ number_format($staffCount, 0, ',', '.') }}</strong>
            <span class="stat-note">Di luar akun admin</span>
        </article>
        <article class="stat-card">
            <span class="stat-label">Modul aktif</span>
            <strong class="stat-value">1</strong>
            <span class="stat-note">Pencatatan keuangan</span>
        </article>
        <article class="stat-card">
            <span class="stat-label">Modul berikutnya</span>
            <strong class="stat-value stat-value-word">HR & barang</strong>
            <span class="stat-note">Belum diaktifkan</span>
        </article>
    </section>
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Komposisi role</h2>
                <p class="muted">Jumlah akun pada setiap bagian.</p>
            </div>
        </div>
        <div class="role-list">
            @foreach ($roleCounts as $role)
                <div class="role-row">
                    <span class="role-dot role-dot-{{ $role->key }}"></span>
                    <span>{{ $role->name }}</span>
                    <strong>{{ number_format($role->users_count, 0, ',', '.') }}</strong>
                </div>
            @endforeach
        </div>
    </section>
    <div class="notice notice-info">
        <strong>Data pegawai dan penggajian belum tersedia.</strong>
        <span>Modul HR akan dibuat setelah tahap keuangan.</span>
    </div>
@endsection
