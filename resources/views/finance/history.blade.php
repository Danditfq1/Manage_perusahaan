@extends('layouts.app')

@section('title', 'Riwayat transaksi')

@section('content')
    @php
        $hasActiveFilters = $filters['range'] !== 'month'
            || ($filters['date'] ?? null) !== today('Asia/Jakarta')->toDateString()
            || isset($filters['type'])
            || isset($filters['scope']);
    @endphp

    <div class="page-heading dashboard-hero">
        <div>
            <div class="eyebrow">BUKU KEUANGAN</div>
            <h1>Riwayat transaksi</h1>
            <p class="muted">Lihat catatan transaksi berdasarkan periode dan unduh laporannya.</p>
        </div>
        <div class="stat-card history-balance">
            <span class="stat-label">Saldo keseluruhan</span>
            <strong class="stat-value">Rp {{ number_format($totalBalance, 0, ',', '.') }}</strong>
            <span class="stat-note">Tunai dan rekening</span>
        </div>
    </div>

    <a
        class="button button-primary transaction-add-button"
        href="{{ route('finance.create', ['from' => 'history']) }}"
        aria-label="Catat transaksi"
        title="Catat transaksi"
        aria-haspopup="dialog"
        data-open-transaction
    >
        <span class="transaction-add-icon" aria-hidden="true"></span>
        <span>Catat transaksi</span>
    </a>

    <section class="panel history-panel" aria-labelledby="history-results-title">
        <div class="panel-heading history-panel-heading">
            <div>
                <h2 id="history-results-title">{{ $periodLabel }}</h2>
                <p class="muted">{{ number_format($transactions->total(), 0, ',', '.') }} transaksi</p>
            </div>
            <div class="history-toolbar">
                <details class="history-filter-menu" name="history-toolbar">
                    <summary class="button button-quiet history-toolbar-toggle">
                        Filter
                        @if ($hasActiveFilters)
                            <span class="history-filter-status" aria-hidden="true"></span>
                            <span class="sr-only">aktif</span>
                        @endif
                    </summary>

                    <form class="history-filter-form" aria-label="Filter transaksi" method="GET" action="{{ route('finance.history') }}">
                        <div class="field">
                            <label for="history-range">Rentang waktu</label>
                            <select id="history-range" name="range">
                                @foreach ($ranges as $value => $label)
                                    <option value="{{ $value }}" @selected($filters['range'] === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="history-date">Tanggal acuan</label>
                            <input id="history-date" name="date" type="date" value="{{ $filters['date'] ?? '' }}">
                        </div>

                        <div class="field">
                            <label for="history-type">Jenis transaksi</label>
                            <select id="history-type" name="type">
                                <option value="">Semua jenis</option>
                                @foreach ($typeLabels as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['type'] ?? null) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="history-scope">Tujuan pengeluaran</label>
                            <select id="history-scope" name="scope">
                                <option value="">Semua tujuan</option>
                                @foreach ($scopeLabels as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['scope'] ?? null) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="history-filter-actions">
                            <button class="button button-primary" type="submit">Terapkan</button>
                            <a class="button button-quiet" href="{{ route('finance.history') }}">Reset</a>
                        </div>
                    </form>
                </details>

                <div class="history-file-actions" role="group" aria-label="Impor dan ekspor">
                    <a class="button button-secondary" href="{{ route('finance.import.index') }}">Impor Excel</a>
                    <details class="history-export-menu" name="history-toolbar">
                        <summary class="button button-secondary history-toolbar-toggle">Ekspor</summary>
                        <form class="history-export-options" method="GET" action="{{ route('finance.history.pdf') }}">
                            @foreach ($filters as $key => $value)
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endforeach

                            <div class="field">
                                <label for="export-start-month">Bulan awal</label>
                                <input id="export-start-month" name="start_month" type="month">
                            </div>
                            <div class="field">
                                <label for="export-end-month">Bulan akhir <span class="muted">(opsional)</span></label>
                                <input id="export-end-month" name="end_month" type="month">
                            </div>

                            <p class="muted history-export-hint">Isi bulan awal saja untuk satu bulan. Kosongkan keduanya untuk mengikuti periode Riwayat.</p>
                            <div class="history-export-buttons">
                                <button class="button button-primary" type="submit" aria-label="Ekspor PDF">PDF</button>
                                <button class="button button-secondary" type="submit" formaction="{{ route('finance.history.excel') }}" aria-label="Ekspor Excel">Excel</button>
                            </div>
                        </form>
                    </details>
                </div>
            </div>
        </div>

        @if ($transactions->isEmpty())
            <div class="empty-state">
                <span class="empty-icon" aria-hidden="true">↗</span>
                <strong>Belum ada transaksi yang cocok</strong>
                <span>Pilih periode atau filter lain untuk melihat transaksi.</span>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table history-table">
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Transaksi</th>
                            <th scope="col">Kategori / tujuan</th>
                            <th scope="col">Metode</th>
                            <th scope="col" class="text-right">Nominal</th>
                            <th scope="col">Dicatat oleh</th>
                            <th scope="col"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $transaction)
                            <tr>
                                <td data-label="Tanggal">{{ $transaction->transaction_date->translatedFormat('d M Y') }}</td>
                                <td data-label="Transaksi">
                                    <div class="history-cell-value">
                                        <span @class([
                                            'type-pill',
                                            'type-pill-income' => $transaction->type === 'income',
                                            'type-pill-expense' => $transaction->type === 'expense',
                                            'type-pill-neutral' => in_array($transaction->type, ['transfer', 'opening'], true),
                                        ])>
                                            {{ $typeLabels[$transaction->type] }}
                                        </span>
                                        @if ($transaction->description)
                                            <span class="table-subtext">{{ $transaction->description }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Kategori / tujuan">
                                    <div class="history-cell-value">
                                        @if ($transaction->type === 'transfer')
                                            {{ $methodLabels[$transaction->from_method] }} → {{ $methodLabels[$transaction->to_method] }}
                                        @elseif ($transaction->type === 'opening')
                                            Saldo awal {{ $methodLabels[$transaction->method] }}
                                        @else
                                            {{ $transaction->category?->name ?? '—' }}
                                            @if ($transaction->type === 'expense')
                                                <span class="table-subtext">{{ $scopeLabels[$transaction->scope] ?? '—' }}</span>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Metode">
                                    @if ($transaction->type === 'transfer')
                                        {{ $methodLabels[$transaction->from_method] }} → {{ $methodLabels[$transaction->to_method] }}
                                    @else
                                        {{ $methodLabels[$transaction->method] }}
                                    @endif
                                </td>
                                <td data-label="Nominal" class="text-right amount-cell">
                                    <span @class([
                                        'stat-positive' => in_array($transaction->type, ['income', 'opening'], true),
                                        'stat-negative' => $transaction->type === 'expense',
                                        'stat-neutral' => $transaction->type === 'transfer',
                                    ])>
                                        @if ($transaction->type === 'expense')−@elseif ($transaction->type === 'transfer')↔ @else+@endif
                                        Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td data-label="Dicatat oleh">
                                    <div class="history-cell-value">
                                        {{ $transaction->user->name }}
                                        @if ($transaction->updatedBy)
                                            <span class="table-subtext">Diubah oleh {{ $transaction->updatedBy->name }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Aksi">
                                    <div class="transaction-links">
                                        @if ($transaction->proof_path)
                                            <a class="text-link" href="{{ route('finance.proof', $transaction) }}">Unduh bukti</a>
                                        @endif
                                        <a class="text-link" href="{{ route('finance.edit', $transaction) }}">Ubah</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($transactions->hasPages())
                <div class="pagination-wrap">
                    {{ $transactions->links() }}
                </div>
            @endif
        @endif
    </section>

    @include('finance._dialog', [
        'transaction' => $newTransaction,
        'transactionOrigin' => 'history',
    ])
@endsection
