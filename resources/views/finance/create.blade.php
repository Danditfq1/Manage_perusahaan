@extends('layouts.app')

@section('title', 'Catat transaksi')

@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">BUKU KEUANGAN</div>
            <h1>Catat transaksi</h1>
            <p class="muted">Semua nominal dicatat dalam rupiah.</p>
        </div>
        <a class="button button-quiet" href="{{ route($cancelRoute) }}">← Kembali</a>
    </div>
    <section class="form-panel">
        @include('finance._form')
    </section>
@endsection
