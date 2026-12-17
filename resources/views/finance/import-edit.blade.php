@extends('layouts.app')

@section('title', 'Ubah transaksi impor')

@php
    $fieldValue = static function (string $name, mixed $current): mixed {
        $value = old($name, $current);

        return is_scalar($value) ? $value : '';
    };
@endphp

@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">PRATINJAU IMPOR</div>
            <h1>Ubah transaksi</h1>
            <p class="muted">Simpan perubahan ini ke draf sebelum menyimpan seluruh impor.</p>
        </div>

        <a class="button button-secondary" href="{{ route('finance.import.index', ['page' => $page]) }}">
            Kembali ke pratinjau
        </a>
    </div>

    <form
        class="form-panel"
        data-import-edit
        method="POST"
        action="{{ route('finance.import.update', ['source' => $row['import_source_id'], 'page' => $page]) }}"
    >
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        @if (! empty($row['issues']))
            <ul class="import-edit-issues">
                @foreach ($row['issues'] as $issue)
                    <li>{{ $issue }}</li>
                @endforeach
            </ul>
        @endif

        <div class="form-grid">
            <div class="field">
                <label for="import-date">Tanggal</label>
                <input
                    id="import-date"
                    name="date"
                    type="date"
                    max="{{ today('Asia/Jakarta')->toDateString() }}"
                    value="{{ $fieldValue('date', $row['transaction_date']) }}"
                >
            </div>

            <div class="field">
                <label for="import-type">Jenis transaksi</label>
                <select id="import-type" name="type">
                    <option value="">Pilih jenis</option>
                    @foreach ($typeLabels as $type => $label)
                        <option data-type="{{ $type }}" value="{{ $label }}" @selected($fieldValue('type', ($typeLabels[$row['type']] ?? '')) === $label)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field" data-import-category>
                <label for="import-category">Pilih kategori</label>
                <select id="import-category" name="category">
                    <option value="">Pilih kategori</option>
                    @foreach ($categoryOptions as $type => $names)
                        <optgroup label="{{ $typeLabels[$type] }}" data-category-type="{{ $type }}">
                            @foreach ($names as $name)
                                <option value="{{ $name }}" @selected($fieldValue('category', $row['category']) === $name && $fieldValue('type', ($typeLabels[$row['type']] ?? '')) === $typeLabels[$type])>
                                    {{ $name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            <div class="field" data-import-category>
                <label for="import-new-category">Kategori baru <span class="optional-mark">Opsional</span></label>
                <input
                    id="import-new-category"
                    name="new_category"
                    maxlength="80"
                    value="{{ $fieldValue('new_category', $row['type'] === null ? $row['category'] : '') }}"
                    aria-describedby="import-new-category-help"
                >
                <small class="muted" id="import-new-category-help">
                    Kategori baru bisa langsung dipilih di draf ini dan masuk ke Setting Kategori setelah impor disimpan.
                </small>
            </div>

            <div class="field">
                <label for="import-amount">Nominal (Rp)</label>
                <input
                    id="import-amount"
                    name="amount"
                    type="number"
                    min="1"
                    max="9000000000000000"
                    step="1"
                    value="{{ $fieldValue('amount', $row['amount']) }}"
                >
            </div>

            <div class="field">
                <label for="import-method">Metode</label>
                <select id="import-method" name="method">
                    <option value="">Pilih metode</option>
                    @foreach ($methodLabels as $label)
                        <option value="{{ $label }}" @selected($fieldValue('method', ($methodLabels[$row['method']] ?? '')) === $label)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field" data-import-scope>
                <label for="import-scope">Tujuan pengeluaran</label>
                <select id="import-scope" name="scope">
                    <option value="">Kosong</option>
                    @foreach ($scopeLabels as $label)
                        <option value="{{ $label }}" @selected($fieldValue('scope', $scopeLabels[$row['scope']] ?? null) === $label)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field field-full">
                <label for="import-description">Keterangan</label>
                <textarea id="import-description" name="description" maxlength="1000" rows="3">{{ $fieldValue('description', $row['description']) }}</textarea>
            </div>
        </div>

        <div class="form-actions">
            <a class="button button-quiet" href="{{ route('finance.import.index', ['page' => $page]) }}">Batal</a>
            <button class="button button-primary" type="submit">Simpan perubahan pratinjau</button>
        </div>
    </form>
    <script src="{{ asset('js/import-edit.js') }}" defer></script>
@endsection

