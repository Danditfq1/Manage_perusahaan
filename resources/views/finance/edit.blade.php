@extends('layouts.app')

@section('title', 'Ubah transaksi')

@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">BUKU KEUANGAN</div>
            <h1>Ubah transaksi</h1>
            <p class="muted">Perubahan akan memperbarui saldo dan laporan terkait.</p>
        </div>
        <a class="button button-quiet" href="{{ $cancelUrl }}">← Kembali</a>
    </div>
    <section class="form-panel">
        @include('finance._form')
    </section>
@endsection
