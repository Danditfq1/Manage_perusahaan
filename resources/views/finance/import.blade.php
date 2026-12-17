@extends('layouts.app')

@section('title', 'Impor transaksi')

@section('content')
    <div class="page-heading dashboard-hero">
        <div>
            <div class="eyebrow">BUKU KEUANGAN</div>
            <h1>Impor transaksi</h1>
            <p class="muted">Unggah file Excel, tinjau dan ubah transaksi, lalu simpan hasil impor.</p>
        </div>
        <a class="button button-secondary" href="{{ route('finance.history') }}">Lihat riwayat</a>
    </div>

    <ol class="import-steps" aria-label="Tahapan impor">
        <li @if (! isset($token)) aria-current="step" @endif><span>1</span> Unggah Excel</li>
        <li @if (isset($token)) aria-current="step" @endif><span>2</span> Tinjau dan edit</li>
        <li><span>3</span> Simpan transaksi</li>
    </ol>

    @if (isset($token))
        <section class="stat-grid stat-grid-four" aria-label="Ringkasan impor">
            @foreach ($typeLabels as $key => $label)
                <article class="stat-card">
                    <span class="stat-label">{{ $label }}</span>
                    <strong class="stat-value">Rp {{ number_format($totals[$key] ?? 0, 0, ',', '.') }}</strong>
                </article>
            @endforeach
            <article class="stat-card">
                <span class="stat-label">Perubahan saldo rekening</span>
                <strong class="stat-value">Rp {{ number_format($bankChange, 0, ',', '.') }}</strong>
            </article>
        </section>

        <section class="panel history-filters" aria-labelledby="preview-title">
            <div class="panel-heading panel-heading-wrap">
                <div>
                    <h2 id="preview-title">Pratinjau impor</h2>
                    <p class="muted">
                        {{ $transactions->total() }} transaksi baru.
                        @if ($pendingCount > 0)
                            {{ $pendingCount }} baris perlu diperbaiki.
                        @endif
                        @if ($duplicateCount > 0)
                            {{ $duplicateCount }} transaksi sudah pernah diimpor.
                        @endif
                        @if ($transactions->hasPages())
                            Menampilkan {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }}.
                        @endif
                    </p>
                </div>
                <div class="import-review-actions">
                    <form method="POST" action="{{ route('finance.import.discard') }}">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <button class="button button-secondary" type="submit">Batalkan impor</button>
                    </form>

                    @if ($transactions->total() > 0)
                        <form method="POST" action="{{ route('finance.import.store') }}">
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">
                            <button class="button button-primary" type="submit" @disabled($pendingCount > 0)>
                                Simpan {{ $transactions->total() }} transaksi
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($pendingCount > 0)
                <p class="import-review-note" role="status">
                    Ringkasan menghitung baris yang sudah lengkap. <a class="text-link" href="{{ route('finance.import.index', ['page' => $firstPendingPage]) }}">Lihat baris yang perlu diperbaiki</a>.
                </p>
            @endif

            @if ($transactions->isNotEmpty())
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Jenis</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Keterangan</th>
                                <th scope="col" class="text-right">Nominal</th>
                                <th scope="col">Metode</th>
                                <th scope="col">Tujuan</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transactions as $row)
                                <tr>
                                    <td data-label="Tanggal">{{ $row['transaction_date'] ?? '—' }}</td>
                                    <td data-label="Jenis">{{ $typeLabels[$row['type']] ?? '—' }}</td>
                                    <td data-label="Kategori">{{ $row['category'] ?? '—' }}</td>
                                    <td data-label="Keterangan">{{ $row['description'] ?? '—' }}</td>
                                    <td data-label="Nominal" class="text-right amount-cell">
                                        @if ($row['amount'] !== null)
                                            Rp {{ number_format($row['amount'], 0, ',', '.') }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td data-label="Metode">{{ $methodLabels[$row['method']] ?? '—' }}</td>
                                    <td data-label="Tujuan">{{ $scopeLabels[$row['scope']] ?? '—' }}</td>
                                    <td data-label="Aksi">
                                        @if (! empty($row['issues']))
                                            <span class="import-row-status">Perlu diperbaiki</span>
                                        @endif
                                        <a class="text-link" href="{{ route('finance.import.edit', ['source' => $row['import_source_id'], 'page' => $transactions->currentPage()]) }}">
                                            Ubah
                                        </a>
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
    @endif

    <section class="form-panel" aria-labelledby="upload-title">
        <div class="page-heading">
            <div>
                <h2 id="upload-title">{{ isset($token) ? 'Pilih file lain' : 'Unggah file Excel' }}</h2>
                <p class="muted">Gunakan sheet Impor pada file .xlsx. Kolom yang kosong bisa dilengkapi di pratinjau. Maksimal 2 MB dan 1.000 transaksi.</p>
            </div>
        </div>

        <form class="stack-form" method="POST" enctype="multipart/form-data" action="{{ route('finance.import.preview') }}">
            @csrf
            <label for="import-workbook">File Excel</label>
            <input id="import-workbook" name="workbook" type="file" accept=".xlsx" required>

            <div class="form-actions">
                <button class="button button-primary" type="submit">Periksa file</button>
            </div>
        </form>
    </section>
@endsection

