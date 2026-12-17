@extends('layouts.app')

@section('title', 'Kelola Pengguna')

@section('content')
    <div class="page-heading dashboard-hero">
        <div>
            <div class="eyebrow">PANEL ADMIN</div>
            <h1>Kelola Pengguna</h1>
            <p class="muted">Buat akun internal dan tentukan akses pengguna berdasarkan role.</p>
        </div>
    </div>

    <div class="category-layout">
        <section class="panel" aria-labelledby="user-list-title">
            <div class="panel-heading"><h2 id="user-list-title">Daftar pengguna</h2></div>
            @if ($users->isEmpty())
                <p class="empty-state">Belum ada pengguna terdaftar.</p>
            @else
                <div class="table-wrap">
                    <table class="data-table user-table">
                        <thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Role</th></tr></thead>
                        <tbody>
                            @foreach ($users as $user)
                                <tr>
                                    <td data-label="Nama">{{ $user->name }}</td>
                                    <td data-label="Email">{{ $user->email }}</td>
                                    <td data-label="Role">{{ $user->role?->name ?? 'Belum ditentukan' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($users->hasPages())
                    <div class="pagination-wrap">{{ $users->links() }}</div>
                @endif
            @endif
        </section>

        <aside class="panel" aria-labelledby="create-user-title">
            <div class="panel-heading"><h2 id="create-user-title">Buat akun</h2></div>
            @if ($roles->isEmpty())
                <div class="stack-form"><p class="muted">Belum ada role yang tersedia untuk akun baru.</p></div>
            @else
                <form class="stack-form" method="POST" action="{{ route('admin.users.store') }}">
                    @csrf
                    <label for="user-name">Nama lengkap</label>
                    <input id="user-name" name="name" value="{{ is_string(old('name')) ? old('name') : '' }}" autocomplete="off" maxlength="255" required>
                    <label for="user-email">Email</label>
                    <input id="user-email" name="email" type="email" value="{{ is_string(old('email')) ? old('email') : '' }}" autocomplete="off" maxlength="255" required>
                    <label for="user-role">Role</label>
                    <select id="user-role" name="role_id" required>
                        <option value="">Pilih role</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected(in_array(old('role_id'), [$role->id, (string) $role->id], true))>{{ $role->name }}</option>
                        @endforeach
                    </select>
                    <label for="user-password">Kata sandi</label>
                    <input id="user-password" name="password" type="password" autocomplete="new-password" minlength="10" aria-describedby="user-password-hint" required>
                    <small class="muted" id="user-password-hint">Minimal 10 karakter.</small>
                    <label for="user-password-confirmation">Ulangi kata sandi</label>
                    <input id="user-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" required>
                    <button class="button button-primary" type="submit">Buat akun</button>
                </form>
            @endif
        </aside>
    </div>
@endsection

