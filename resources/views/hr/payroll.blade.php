@extends('layouts.app')

@section('title', 'Penggajian')

@section('content')
    <div class="page-heading dashboard-hero">
        <div>
            <div class="eyebrow">HR</div>
            <h1>Penggajian</h1>
            <p class="muted">Tinjau absensi, pembayaran, dan kasbon per karyawan.</p>
        </div>
    </div>

    <section class="panel">
        <div class="panel-heading"><h2>Daftar karyawan</h2></div>

        @if ($employees->isEmpty())
            <div class="empty-state"><strong>Belum ada karyawan.</strong></div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Posisi</th>
                            <th scope="col">Gaji harian</th>
                            <th scope="col">Lembur per jam</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <th scope="row">{{ $employee->name }}</th>
                                <td>{{ $employee->position }}</td>
                                <td>Rp {{ number_format($employee->daily_salary, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format($employee->overtime_pay, 0, ',', '.') }}</td>
                                <td>
                                    <a class="button button-secondary button-small" href="{{ route('hr.payroll.show', $employee) }}"
                                        data-review-employee="{{ $employee->name }}">Tinjau</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($employees->hasPages())
                <div class="pagination-wrap">{{ $employees->links() }}</div>
            @endif
        @endif
    </section>

    <dialog id="hr-review-dialog" class="hr-dialog" aria-labelledby="hr-review-title">
        <div class="hr-dialog-heading">
            <h2 id="hr-review-title">Tinjau karyawan</h2>
            <form method="dialog"><button class="button button-quiet button-small" type="submit" aria-label="Tutup">✕</button></form>
        </div>
        <div class="hr-payroll-actions">
            <a class="button button-primary" data-review-pay>Gaji dan absensi</a>
            <a class="button button-secondary" data-review-advance>Kasbon</a>
        </div>
    </dialog>

    <link rel="stylesheet" href="{{ asset('css/hr-payroll.css') }}">
    <script src="{{ asset('js/payroll.js') }}" defer></script>
@endsection

