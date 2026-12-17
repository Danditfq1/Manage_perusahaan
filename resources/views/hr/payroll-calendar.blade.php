@extends('layouts.app')

@section('title', 'Gaji dan Absensi')

@section('content')
    @php
        $url = route('hr.payroll.show', $employee);
        $rupiah = fn ($amount) => 'Rp '.number_format($amount, 0, ',', '.');
        $hours = fn ($minutes) => intdiv($minutes, 60).' jam '.($minutes % 60).' menit';
    @endphp

    <div class="page-heading dashboard-hero">
        <div>
            <div class="eyebrow">Penggajian</div>
            <h1>{{ $employee->name }}</h1>
            <p class="muted">
                {{ $employee->position }} · {{ $rupiah($employee->daily_salary) }}/hari
                @if ($employee->half_day_salary !== null)
                    · {{ $rupiah($employee->half_day_salary) }}/setengah hari
                @endif
                · {{ $rupiah($employee->overtime_pay) }}/jam lembur
            </p>
        </div>
        <a class="button button-secondary" href="{{ route('hr.payroll.index') }}">Daftar karyawan</a>
    </div>

    @if ($download)
        <div class="hr-slip-notice">
            <a class="button button-secondary" href="{{ route('hr.payroll.slip', [$employee, $download]) }}">Unduh ulang slip PDF</a>
            <iframe hidden title="Unduhan slip gaji" src="{{ route('hr.payroll.slip', [$employee, $download]) }}"></iframe>
        </div>
    @endif

    <section class="panel hr-payroll-panel" aria-labelledby="calendar-title">
        <div class="panel-heading panel-heading-wrap">
            <div>
                <h2 id="calendar-title">Absensi · {{ $month->translatedFormat('F Y') }}</h2>
                <p class="muted">Pilih tanggal untuk menambah atau mengubah absensi dan lembur.</p>
            </div>
            <form class="hr-payroll-actions" method="GET" action="{{ $url }}">
                <a class="button button-quiet button-small" href="{{ $url }}?month={{ $month->subMonth()->format('Y-m') }}" aria-label="Bulan sebelumnya">←</a>
                <label class="sr-only" for="hr-month">Bulan absensi</label>
                <input id="hr-month" type="month" name="month" value="{{ $month->format('Y-m') }}" required>
                <button class="button button-secondary button-small" type="submit">Lihat</button>
                <a class="button button-quiet button-small" href="{{ $url }}?month={{ $month->addMonth()->format('Y-m') }}" aria-label="Bulan berikutnya">→</a>
            </form>
        </div>

        <div class="hr-calendar-wrap" tabindex="0" aria-label="Kalender absensi bulanan">
            <div class="hr-month-grid">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day)
                    <span class="hr-calendar-weekday">{{ $day }}</span>
                @endforeach

                @for ($date = $first; $date <= $last; $date = $date->addDay())
                    @if ($date->month !== $month->month)
                        <span class="hr-calendar-empty" aria-hidden="true"></span>
                    @else
                        @php
                            $key = $date->toDateString();
                            $record = $attendance->get($key);
                            $paid = $record?->payroll_reference !== null;
                            $label = $record ? ((int) $record->work_units === 2 ? 'Hadir penuh' : 'Setengah hari') : 'Tambah absen';
                        @endphp
                        <button type="button" @class(['hr-calendar-day', 'is-paid' => $paid, 'is-unpaid' => $record && ! $paid])
                            data-hr-date="{{ $key }}" data-units="{{ $record?->work_units ?? 2 }}"
                            data-overtime="{{ $record?->overtime_minutes ?? 0 }}" data-existing="{{ $record ? '1' : '0' }}"
                            @disabled($paid || $date > $today)>
                            <strong>{{ $date->day }}</strong>
                            @if ($date <= $today || $record)
                                <small>{{ $label }}</small>
                            @endif
                            @if ($record)
                                <small>{{ $paid ? 'Dibayar' : 'Belum dibayar' }}</small>
                                @if ($record->overtime_minutes)
                                    <small>{{ $hours($record->overtime_minutes) }}</small>
                                @endif
                            @endif
                        </button>
                    @endif
                @endfor
            </div>
        </div>
    </section>

    <section id="gaji" class="panel hr-payroll-panel">
        <div class="panel-heading">
            <div>
                <h2>Bayar gaji</h2>
                <p class="muted">Sistem menghitung absensi dan lembur yang belum dibayar dalam rentang pilihan.</p>
            </div>
        </div>
        <form class="hr-payroll-form" method="GET" action="{{ $url }}#gaji">
            <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
            <label>Mulai <input type="date" name="from" value="{{ $from }}" max="{{ $today->toDateString() }}" required></label>
            <label>Sampai <input type="date" name="to" value="{{ $to }}" max="{{ $today->toDateString() }}" required></label>
            <button class="button button-secondary" type="submit">Tinjau gaji</button>
        </form>
        @if ($review !== null)
            @if ($review['gross'] <= 0)
                <p class="hr-payroll-note muted">Tidak ada gaji yang dapat dibayar dalam rentang ini.</p>
            @else
                <form class="hr-payroll-review" method="POST" action="{{ route('hr.payroll.store', $employee) }}"
                    data-confirm-payroll="{{ $employee->name }}" data-payroll-gross="{{ $review['gross'] }}">
                    @csrf
                    <input type="hidden" name="from" value="{{ $from }}">
                    <input type="hidden" name="to" value="{{ $to }}">
                    <input type="hidden" name="review" value="{{ $review['signature'] }}">
                    <dl class="hr-payroll-totals">
                        <div><dt>Hari kerja</dt><dd>{{ number_format($review['units'] / 2, $review['units'] % 2, ',', '.') }} hari</dd></div>
                        <div><dt>Gaji pokok</dt><dd>{{ $rupiah($review['base']) }}</dd></div>
                        <div><dt>Lembur · {{ $hours($review['minutes']) }}</dt><dd>{{ $rupiah($review['overtime']) }}</dd></div>
                        <div><dt>Gaji bersih</dt><dd data-payroll-net aria-live="polite">{{ $rupiah($review['gross']) }}</dd></div>
                    </dl>
                    <div class="hr-payroll-form">
                        <label>
                            Potongan kasbon
                            <input name="advance_deduction" data-rupiah inputmode="numeric" placeholder="0"
                                value="{{ old('advance_deduction') }}"
                                data-max-amount="{{ min($advanceBalance, $review['gross']) }}">
                        </label>
                        <p class="muted">Sisa kasbon {{ $rupiah($advanceBalance) }}. Kosongkan untuk menunda potongan.</p>
                        <button class="button button-primary" type="submit">Konfirmasi bayar</button>
                    </div>
                </form>
            @endif
        @endif
    </section>

    <section id="kasbon" class="panel hr-payroll-panel">
        <div class="panel-heading">
            <div>
                <h2>Kasbon</h2>
                <p class="muted">Sisa kasbon {{ $rupiah($advanceBalance) }}</p>
            </div>
        </div>

        <form class="hr-payroll-form" method="POST" action="{{ route('hr.payroll.advance', $employee) }}">
            @csrf
            <label>Tanggal <input type="date" name="advance_date" value="{{ old('advance_date', $today->toDateString()) }}" max="{{ $today->toDateString() }}" required></label>
            <label>Nominal <input name="advance_amount" inputmode="numeric" data-rupiah data-min-amount="1" data-max-amount="999999999999" value="{{ old('advance_amount') }}" required></label>
            <label>Catatan <input name="note" maxlength="250" value="{{ old('note') }}"></label>
            <button class="button button-primary" type="submit">Catat kasbon</button>
        </form>

        @if ($advances->isEmpty())
            <p class="hr-payroll-note muted">Belum ada kasbon.</p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th scope="col">Tanggal</th><th scope="col">Nominal kasbon</th><th scope="col">Catatan</th></tr></thead>
                    <tbody>
                        @foreach ($advances as $advance)
                            <tr>
                                <td>{{ $advance->advance_date }}</td>
                                <td>{{ $rupiah($advance->amount) }}</td>
                                <td>{{ $advance->note ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($advances->hasPages())
                <div class="pagination-wrap">{{ $advances->fragment('kasbon')->links() }}</div>
            @endif
        @endif
    </section>

    <section class="panel hr-payroll-panel" id="pembayaran">
        <div class="panel-heading"><h2>Riwayat pembayaran</h2></div>
        @if ($payments->isEmpty())
            <p class="hr-payroll-note muted">Belum ada pembayaran gaji.</p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Periode</th>
                            <th scope="col">Tanggal bayar</th>
                            <th scope="col">Potongan kasbon</th>
                            <th scope="col">Gaji bersih</th>
                            <th scope="col">Slip</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td>{{ $payment->week_start }} – {{ $payment->period_end ?? \Carbon\CarbonImmutable::parse($payment->week_start)->addDays(6)->toDateString() }}</td>
                                <td>{{ \Carbon\CarbonImmutable::parse($payment->paid_at)->timezone('Asia/Jakarta')->format('d/m/Y') }}</td>
                                <td>{{ $rupiah($payment->advance_deduction) }}</td>
                                <td>{{ $rupiah($payment->amount) }}</td>
                                <td><a class="text-link" href="{{ route('hr.payroll.slip', [$employee, $payment->reference]) }}">Unduh PDF</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($payments->hasPages())
                <div class="pagination-wrap">{{ $payments->fragment('pembayaran')->links() }}</div>
            @endif
        @endif
    </section>

    <dialog id="hr-attendance-dialog" class="hr-dialog" aria-labelledby="hr-attendance-title">
        <div class="hr-dialog-heading">
            <h2 id="hr-attendance-title">Absensi</h2>
            <form method="dialog"><button class="button button-quiet button-small" type="submit" aria-label="Tutup">✕</button></form>
        </div>
        <form method="POST" action="{{ route('hr.payroll.attendance', $employee) }}" data-hr-attendance>
            @csrf
            <input type="hidden" name="date">
            <label>
                Kehadiran
                <select name="work_units" required>
                    <option value="2">Hadir penuh</option>
                    <option value="1">Setengah hari</option>
                </select>
            </label>
            <div class="hr-payroll-actions">
                <label>Jam lembur <input name="overtime_hours" type="number" min="0" max="24" value="0"></label>
                <label>Menit tambahan <input name="overtime_minutes" type="number" min="0" max="59" value="0"></label>
            </div>
            <div class="hr-payroll-actions">
                <button class="button button-primary" type="submit">Simpan absensi</button>
                <button class="button button-quiet" type="submit" name="remove" value="1" data-hr-delete hidden>Hapus absensi</button>
            </div>
        </form>
    </dialog>

    <link rel="stylesheet" href="{{ asset('css/hr-payroll.css') }}">
    <script src="{{ asset('js/rupiah-input.js') }}" defer></script>
    <script src="{{ asset('js/payroll.js') }}" defer></script>
@endsection

