@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <section class="auth-card">
        <h1>Selamat datang</h1>
        <p class="muted">Masuk menggunakan akun Serajaya yang diberikan admin.</p>
        <form method="POST" action="{{ route('login.store') }}" class="stack-form">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ is_string(old('email')) ? old('email') : '' }}" autocomplete="username" maxlength="255" @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror required autofocus>
            @error('email')
                <span class="field-error" id="login-email-error" role="alert">{{ $message }}</span>
            @enderror
            <label for="password">Kata sandi</label>
            <input id="password" name="password" type="password" autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="login-password-error" @enderror required>
            @error('password')
                <span class="field-error" id="login-password-error" role="alert">{{ $message }}</span>
            @enderror
            <label class="check-row" for="remember">
                <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember') == '1') @error('remember') aria-invalid="true" aria-describedby="login-remember-error" @enderror>
                <span>Ingat saya di perangkat ini</span>
            </label>
            @error('remember')
                <span class="field-error" id="login-remember-error" role="alert">{{ $message }}</span>
            @enderror
            <button class="button button-primary button-wide" type="submit">Masuk ke Serajaya <span aria-hidden="true">→</span></button>
        </form>
        <a class="auth-link" href="{{ route('password.request') }}">Lupa kata sandi?</a>
    </section>
@endsection
