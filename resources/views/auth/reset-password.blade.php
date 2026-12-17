@extends('layouts.app')

@section('title', 'Buat kata sandi baru')

@section('content')
    <section class="auth-card">
        <div class="eyebrow">KEAMANAN AKUN</div>
        <h1>Buat kata sandi baru</h1>
        <p class="muted">Gunakan kata sandi minimal 10 karakter.</p>
        <form method="POST" action="{{ route('password.store') }}" class="stack-form">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" autocomplete="email" required>
            <label for="password">Kata sandi baru</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required>
            <label for="password_confirmation">Ulangi kata sandi baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            <button class="button button-primary button-wide" type="submit">Simpan kata sandi</button>
        </form>
    </section>
@endsection
