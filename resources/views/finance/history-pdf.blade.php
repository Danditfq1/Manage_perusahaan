<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Riwayat transaksi Serajaya</title>
    <style>
        @page {
            margin: 32pt 36pt;
        }

        body {
            margin: 0;
            color: #172f32;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9pt;
        }

        .brand {
            margin: 0 0 5pt;
            color: #087360;
            font-size: 10pt;
            font-weight: bold;
        }

        h1 {
            margin: 0 0 7pt;
            font-size: 22pt;
        }

        .period {
            margin: 0 0 17pt;
            color: #425e60;
        }

        table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }

        thead {
            display: table-header-group;
        }

        th, td {
            padding: 7pt 8pt;
            border-bottom: 1pt solid #e0ece8;
            text-align: left;
            vertical-align: top;
            word-wrap: break-word;
        }

        th {
            color: #104e46;
            background: #e7f3ef;
        }

        .amount {
            text-align: right;
            white-space: nowrap;
        }

        .detail {
            margin-top: 2pt;
            color: #425e60;
            font-size: 8pt;
            line-height: 1.15;
        }

        .summary-heading {
            margin: 0 0 5pt;
            font-weight: bold;
        }

        .summary-as-of {
            display: block;
            margin-top: 3pt;
            color: #425e60;
            font-weight: normal;
        }

        .summary {
            margin-bottom: 17pt;
        }

        .summary td {
            border: 1pt solid #dcebe6;
            background: #f0f7f5;
        }

        .summary-label {
            display: block;
            margin-bottom: 4pt;
            color: #425e60;
        }

        .summary-value {
            font-size: 11pt;
            font-weight: bold;
        }

        .empty {
            padding: 13pt 8pt;
            text-align: center;
        }
    </style>
</head>
<body>
    <p class="brand">SERAJAYA</p>
    <h1>Riwayat transaksi</h1>
    <p class="summary-heading">
        Pemasukan dan pengeluaran: {{ $snapshot['periodLabel'] }}
        <span class="summary-as-of">Saldo saat ini per {{ $snapshot['dateLabel'] }}</span>
    </p>
    <table class="summary">
        <tbody>
            <tr>
                @foreach ($snapshot['amounts'] as $label => $amount)
                    <td>
                        <span class="summary-label">{{ $label }}</span>
                        <strong class="summary-value">Rp {{ number_format($amount, 0, ',', '.') }}</strong>
                    </td>
                @endforeach
            </tr>
        </tbody>
    </table>

    <p class="period">
        Periode riwayat: {{ $periodLabel }}
        @isset($filters['type'])
            · {{ $typeLabels[$filters['type']] }}
        @endisset
        @isset($filters['scope'])
            · {{ $scopeLabels[$filters['scope']] }}
        @endisset
    </p>

    <table>
        <thead>
            <tr>
                <th style="width: 10%">Tanggal</th>
                <th style="width: 29%">Jenis dan keterangan</th>
                <th style="width: 14%">Kategori / tujuan</th>
                <th style="width: 13%">Metode</th>
                <th class="amount" style="width: 18%">Nominal</th>
                <th style="width: 16%">Dicatat oleh</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $transaction)
                <tr>
                    <td>{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                    <td>
                        <strong>{{ $typeLabels[$transaction->type] }}</strong>
                        @if ($transaction->description)
                            <div class="detail">{{ $transaction->description }}</div>
                        @endif
                    </td>
                    <td>
                        {{ $transaction->category?->name ?? '—' }}
                        @if ($transaction->scope)
                            <div class="detail">{{ $scopeLabels[$transaction->scope] }}</div>
                        @endif
                    </td>
                    <td>
                        @if ($transaction->type === 'transfer')
                            {{ $methodLabels[$transaction->from_method] }} → {{ $methodLabels[$transaction->to_method] }}
                        @else
                            {{ $methodLabels[$transaction->method] }}
                        @endif
                    </td>
                    <td class="amount">
                        {{ $transaction->type === 'expense' ? '−' : ($transaction->type === 'transfer' ? '' : '+') }}Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                    </td>
                    <td>{{ $transaction->user->name }}</td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="6">Belum ada transaksi yang cocok.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

