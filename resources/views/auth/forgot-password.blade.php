@extends('layouts.app')

@section('title', 'Atur ulang kata sandi')

@section('content')
    <section class="auth-card">
        <div class="eyebrow">BANTUAN AKUN</div>
        <h1>Lupa kata sandi?</h1>
        <p class="muted">Masukkan email akun Anda. Jika terdaftar, kami akan mengirim tautan untuk mengatur ulang kata sandi.</p>
        <form method="POST" action="{{ route('password.email') }}" class="stack-form">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            <button class="button button-primary button-wide" type="submit">Kirim tautan reset</button>
        </form>
        <a class="auth-link" href="{{ route('login') }}">Kembali ke halaman masuk</a>
    </section>
@endsection
