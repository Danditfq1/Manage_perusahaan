<dialog
    class="transaction-dialog"
    aria-labelledby="transaction-dialog-title"
    data-transaction-dialog
    @if (old('transaction_popup') === '1' && $errors->any()) data-reopen @endif
>
    <div class="transaction-dialog-heading">
        <h2 id="transaction-dialog-title">Catat transaksi</h2>
        <button class="button button-quiet" type="button" aria-label="Tutup popup" data-close-transaction>×</button>
    </div>

    @if (old('transaction_popup') === '1' && $errors->any())
        <div class="alert alert-error" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('finance._form', ['isPopup' => true])
</dialog>
