@extends('layouts.app')

@section('title', 'Setting Kategori')

@section('content')
    <div class="page-heading dashboard-hero">
        <div>
            <div class="eyebrow">PENGATURAN KEUANGAN</div>
            <h1>Setting Kategori</h1>
            <p class="muted">Kelola kategori pengeluaran dan pendapatan.</p>
        </div>
    </div>

    <div class="category-layout category-settings">
        <div class="category-settings-groups">
            @foreach ($categoryTypes as $type => $label)
                @php($categories = $categoryGroups->get($type, collect()))

                <section class="panel" aria-labelledby="categories-{{ $type }}-title">
                    <div class="panel-heading">
                        <div>
                            <h2 id="categories-{{ $type }}-title">{{ $label }}</h2>
                            <p class="muted">{{ number_format($categories->count(), 0, ',', '.') }} kategori</p>
                        </div>
                    </div>

                    <div class="category-list">
                        @forelse ($categories as $category)
                            <div class="category-row">
                                <div class="category-details">
                                    <span class="category-name">{{ $category->name }}</span>
                                    <div class="category-meta">
                                        <span @class([
                                            'type-pill',
                                            'type-pill-income' => $category->is_active,
                                            'type-pill-neutral' => ! $category->is_active,
                                        ])>
                                            {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                        <span class="muted">
                                            {{ number_format($category->transactions_count, 0, ',', '.') }} transaksi
                                        </span>
                                    </div>
                                </div>

                                <div class="category-actions">
                                    <form method="POST" action="{{ route('finance.categories.update', $category) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $category->is_active ? 0 : 1 }}">
                                        <button class="button button-secondary button-small" type="submit">
                                            {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('finance.categories.destroy', $category) }}"
                                        @if ((int) $category->transactions_count === 0)
                                            data-confirm-category-delete="{{ $category->name }}"
                                        @endif
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button class="button button-quiet button-small button-category-delete" type="submit">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="category-empty muted">Belum ada kategori {{ mb_strtolower($label) }}.</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>

        <aside class="panel" aria-labelledby="add-category-title">
            <div class="panel-heading">
                <div>
                    <h2 id="add-category-title">Tambah kategori</h2>
                    <p class="muted">Kategori aktif bisa dipilih saat mencatat transaksi.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('finance.categories.store') }}" class="stack-form">
                @csrf

                <label for="category-name">Nama kategori</label>
                <input
                    id="category-name"
                    name="name"
                    value="{{ is_string(old('name')) ? old('name') : '' }}"
                    maxlength="80"
                    required
                >

                <label for="category-type">Jenis</label>
                <select id="category-type" name="type" required>
                    @foreach ($categoryTypes as $type => $label)
                        <option value="{{ $type }}" @selected(old('type', 'expense') === $type)>{{ $label }}</option>
                    @endforeach
                </select>

                <button class="button button-primary" type="submit">Tambah kategori</button>
            </form>
        </aside>
    </div>
@endsection

