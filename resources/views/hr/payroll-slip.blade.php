<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Slip gaji {{ $employee->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #182d38; margin: 28px; }
        h1 { margin: 5px 0 18px; }
        h2 { font-size: 15px; margin-top: 24px; }
        p { margin: 5px 0; }
        .brand { color: #0a675b; font-weight: bold; }
        table { border-collapse: collapse; width: 100%; margin: 12px 0; }
        th, td { border-bottom: 1px solid #d8e4e4; padding: 8px; text-align: left; }
        .amount { text-align: right; }
        .total { background: #e2f0ec; font-weight: bold; }
    </style>
</head>
<body>
    @php
        $rupiah = fn ($amount) => 'Rp '.number_format($amount, 0, ',', '.');
        $date = fn ($value) => \Carbon\CarbonImmutable::parse($value)->locale('id')->translatedFormat('d F Y');
        $end = $payment->period_end ?? \Carbon\CarbonImmutable::parse($payment->week_start)->addDays(6)->toDateString();
        $units = $payment->work_units ?? $payment->days_worked * 2;
        $minutes = $payment->overtime_minutes;
        $overtime = $minutes === null
            ? number_format($payment->overtime_hundredths / 100, 2, ',', '.').' jam'
            : intdiv($minutes, 60).' jam '.($minutes % 60).' menit';
    @endphp

    <p class="brand">SERAJAYA</p>
    <h1>Slip gaji</h1>
    <p><strong>{{ $employee->name }}</strong></p>
    <p>Periode {{ $date($payment->week_start) }} – {{ $date($end) }}</p>
    <p>Dibayar {{ $date(\Carbon\CarbonImmutable::parse($payment->paid_at)->timezone('Asia/Jakarta')) }}</p>

    <table>
        <thead><tr><th>Rincian</th><th class="amount">Nominal</th></tr></thead>
        <tbody>
            <tr><td>Gaji pokok · {{ number_format($units / 2, $units % 2, ',', '.') }} hari kerja</td><td class="amount">{{ $rupiah($payment->amount - $payment->overtime_amount + $payment->advance_deduction) }}</td></tr>
            <tr><td>Lembur · {{ $overtime }}</td><td class="amount">{{ $rupiah($payment->overtime_amount) }}</td></tr>
            <tr><td>Potongan kasbon</td><td class="amount">{{ $payment->advance_deduction ? '- ' : '' }}{{ $rupiah($payment->advance_deduction) }}</td></tr>
            <tr class="total"><td>Gaji bersih</td><td class="amount">{{ $rupiah($payment->amount) }}</td></tr>
        </tbody>
    </table>

    @if ($dates->isNotEmpty())
        <h2>Absensi yang dibayar</h2>
        <table>
            <thead><tr><th>Tanggal</th><th>Kehadiran</th><th>Lembur</th></tr></thead>
            <tbody>
                @foreach ($dates as $attendance)
                    <tr>
                        <td>{{ $date($attendance->attendance_date) }}</td>
                        <td>{{ (int) $attendance->work_units === 2 ? 'Hadir penuh' : 'Setengah hari' }}</td>
                        <td>{{ intdiv($attendance->overtime_minutes, 60) }} jam {{ $attendance->overtime_minutes % 60 }} menit</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>

