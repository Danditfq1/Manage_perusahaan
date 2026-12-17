@php
    $isEditing = $transaction->exists;
    $isPopup = $isPopup ?? false;
    $selectedType = old('type', $transaction->type);
    $selectedCategory = old('category_id', $transaction->category_id);
    $selectedScope = old('scope', $transaction->scope);
    $fieldValue = static function (string $key, mixed $default): mixed {
        $value = old($key, $default);

        return is_scalar($value) ? $value : null;
    };
    $errorStep = $errors->has('type') ? 1 : ($errors->has('scope') ? 2 : ($errors->any() ? 3 : 1));
@endphp
<form method="POST" enctype="multipart/form-data" action="{{ $isEditing ? route('finance.update', $transaction) : route('finance.store') }}" class="stack-form transaction-form" data-transaction-form data-error-step="{{ $errorStep }}">
    @csrf
    @if ($isEditing)
        @method('PUT')
    @endif
    @if ($isPopup)
        <input type="hidden" name="transaction_popup" value="1">
    @endif
    @if (($transactionOrigin ?? null) === 'history')
        <input type="hidden" name="transaction_origin" value="history">
    @endif

    <p class="transaction-progress" data-transaction-progress aria-live="polite" hidden></p>
    <fieldset class="transaction-step" data-transaction-step="1">
        <legend>Jenis transaksi</legend>
        <div class="transaction-choices">
            @foreach (['expense' => 'Pengeluaran', 'income' => 'Pemasukan', 'transfer' => 'Pemindahan saldo', 'opening' => 'Saldo awal'] as $value => $label)
                <label class="transaction-choice">
                    <input name="type" type="radio" value="{{ $value }}" @checked($selectedType === $value) required>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <fieldset class="transaction-step" data-transaction-step="2" data-show-for="expense">
        <legend>Tujuan pengeluaran</legend>
        <div class="transaction-choices">
            @foreach (['household' => 'Rumah', 'company' => 'Perusahaan'] as $value => $label)
                <label class="transaction-choice">
                    <input name="scope" type="radio" value="{{ $value }}" @checked($selectedScope === $value) data-required>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <fieldset class="transaction-step" data-transaction-step="3">
        <legend>Detail transaksi</legend>
        <div class="form-grid">
            <div class="field">
                <label for="transaction_date">Tanggal <span class="required-mark">*</span></label>
                <input id="transaction_date" name="transaction_date" type="date" value="{{ $fieldValue('transaction_date', $transaction->transaction_date?->format('Y-m-d') ?? today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required>
            </div>
            <div class="field">
                <label for="amount">Nominal (Rp) <span class="required-mark">*</span></label>
                <input
                    id="amount"
                    name="amount"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]+|[0-9]{1,3}(\.[0-9]{3})+"
                    data-rupiah
                    data-min-amount="1"
                    data-max-amount="9000000000000000"
                    autocomplete="off"
                    value="{{ $fieldValue('amount', $transaction->amount) }}"
                    placeholder="Contoh 400.000"
                    required
                >
            </div>
            <div class="field" data-show-for="income,expense">
                <label for="category_id">Kategori <span class="required-mark">*</span></label>
                <select id="category_id" name="category_id" data-required>
                    <option value="">Pilih kategori</option>
                    @foreach ($categories->where('type', 'income') as $category)
                        <option value="{{ $category->id }}" @selected(in_array($selectedCategory, [$category->id, (string) $category->id], true)) data-category-type="income">{{ $category->name }} · Pemasukan</option>
                    @endforeach
                    @foreach ($categories->where('type', 'expense') as $category)
                        <option value="{{ $category->id }}" @selected(in_array($selectedCategory, [$category->id, (string) $category->id], true)) data-category-type="expense">{{ $category->name }} · Pengeluaran</option>
                    @endforeach
                </select>
            </div>
            <div class="field" data-show-for="income,expense,opening">
                <label for="method">Metode <span class="required-mark">*</span></label>
                <select id="method" name="method" data-required>
                    <option value="">Pilih metode</option>
                    <option value="cash" @selected(old('method', $transaction->method) === 'cash')>Uang tunai</option>
                    <option value="bank" @selected(old('method', $transaction->method) === 'bank')>Rekening / saldo</option>
                </select>
            </div>
            <div class="field" data-show-for="transfer">
                <label for="from_method">Pindahkan dari <span class="required-mark">*</span></label>
                <select id="from_method" name="from_method" data-required>
                    <option value="">Pilih sumber</option>
                    <option value="cash" @selected(old('from_method', $transaction->from_method) === 'cash')>Uang tunai</option>
                    <option value="bank" @selected(old('from_method', $transaction->from_method) === 'bank')>Rekening / saldo</option>
                </select>
            </div>
            <div class="field" data-show-for="transfer">
                <label for="to_method">Pindahkan ke <span class="required-mark">*</span></label>
                <select id="to_method" name="to_method" data-required>
                    <option value="">Pilih tujuan</option>
                    <option value="cash" @selected(old('to_method', $transaction->to_method) === 'cash')>Uang tunai</option>
                    <option value="bank" @selected(old('to_method', $transaction->to_method) === 'bank')>Rekening / saldo</option>
                </select>
            </div>
            <div class="field field-full">
                <label for="description">Keterangan <span class="optional-mark">Opsional</span></label>
                <textarea id="description" name="description" rows="3" maxlength="1000" placeholder="Tambahkan catatan singkat">{{ $fieldValue('description', $transaction->description) }}</textarea>
            </div>
            <div class="field field-full">
                <label for="proof">Bukti <span class="optional-mark">Opsional</span></label>
                <input id="proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="proof-hint">
                <small class="muted" id="proof-hint">JPG, PNG, atau WebP. Gambar di atas 200 KB dikompres otomatis.</small>
                <small class="muted" data-proof-status role="status"></small>
                @if ($isEditing && $transaction->proof_path)
                    <a class="text-link" href="{{ route('finance.proof', $transaction) }}">Unduh bukti saat ini</a>
                @endif
            </div>
        </div>
    </fieldset>

    <div class="form-actions">
        @if ($isPopup)
            <button class="button button-quiet" type="button" data-close-transaction>Batal</button>
        @else
            <a class="button button-quiet" href="{{ $cancelUrl ?? route($cancelRoute ?? 'finance.index') }}">Batal</a>
        @endif
        <button class="button button-secondary" type="button" data-transaction-back hidden>Kembali</button>
        <button class="button button-primary" type="button" data-transaction-next hidden>Lanjut</button>
        <button class="button button-primary" type="submit" data-transaction-submit>{{ $isEditing ? 'Simpan perubahan' : 'Simpan transaksi' }}</button>
    </div>
</form>
<script src="{{ asset('js/rupiah-input.js') }}" defer></script>
<script src="{{ asset('js/transaction-form.js') }}" defer></script>
