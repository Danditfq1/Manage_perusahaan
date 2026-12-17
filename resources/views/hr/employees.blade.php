@extends('layouts.app')

@section('title', 'Data Karyawan')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/hr-payroll.css') }}">
    <script src="{{ asset('js/rupiah-input.js') }}" defer></script>
    <script src="{{ asset('js/employee-dialog.js') }}" defer></script>
@endpush

@section('content')
    @php
        $page = $employees->currentPage();
        $listUrl = route('hr.employees.index', ['page' => $page]);
        $rupiah = fn ($amount) => 'Rp '.number_format($amount, 0, ',', '.');
    @endphp

    <div class="page-heading dashboard-hero">
        <div>
            <div class="eyebrow">HR</div>
            <h1>Data Karyawan</h1>
            <p class="muted">{{ number_format($employees->total(), 0, ',', '.') }} karyawan</p>
        </div>
        <a class="button button-primary" data-employee-dialog href="{{ route('hr.employees.index', ['page' => $page, 'tambah' => 1]) }}">
            <span aria-hidden="true">+</span> Tambah karyawan
        </a>
    </div>

    <section class="panel" aria-label="Daftar karyawan">
        @if ($employees->isEmpty())
            <div class="empty-state">
                <strong>Belum ada data karyawan</strong>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Karyawan</th>
                            <th scope="col">Bergabung</th>
                            <th scope="col" class="text-right">Gaji harian</th>
                            <th scope="col" class="text-right">Lembur per jam</th>
                            <th scope="col" class="text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td data-label="Karyawan">
                                    <strong>{{ $employee->name }}</strong>
                                    <small class="hr-employee-meta">{{ $employee->position }}</small>
                                    <small class="hr-employee-meta">{{ $employee->address }}</small>
                                </td>
                                <td data-label="Bergabung">{{ $employee->joined_month->locale('id')->translatedFormat('F Y') }}</td>
                                <td data-label="Gaji harian" class="text-right">{{ $rupiah($employee->daily_salary) }}</td>
                                <td data-label="Lembur per jam" class="text-right">{{ $rupiah($employee->overtime_pay) }}</td>
                                <td data-label="Aksi" class="text-right">
                                    <a class="button button-secondary button-small" data-employee-dialog
                                        href="{{ route('hr.employees.index', ['page' => $page, 'ubah' => $employee->id]) }}"
                                        aria-label="Ubah data {{ $employee->name }}">Ubah</a>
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

    @if ($adding || $editing)
        @include('hr._employee-dialog')
    @endif

@endsection

