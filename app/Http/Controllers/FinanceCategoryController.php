<?php

namespace App\Http\Controllers;

use App\Models\FinanceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceCategoryController extends Controller
{
    private const TYPES = [
        'expense' => 'Pengeluaran',
        'income' => 'Pendapatan',
    ];

    public function index(): View
    {
        return view('finance.categories', [
            'categoryTypes' => self::TYPES,
            'categoryGroups' => FinanceCategory::withCount('transactions')
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get()
                ->groupBy('type'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 80 karakter.',
            'type.in' => 'Pilih Pengeluaran atau Pendapatan.',
        ]);

        $category = FinanceCategory::firstOrCreate($data);
        if (! $category->wasRecentlyCreated) {
            return back()->withInput()->withErrors(['name' => 'Kategori dengan nama dan jenis tersebut sudah ada.']);
        }

        return redirect()->route('finance.categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, FinanceCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
        $category->update($data);

        return redirect()->route('finance.categories.index')->with('success', 'Status kategori berhasil diperbarui.');
    }

    public function destroy(FinanceCategory $category): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($category): bool {
            $current = FinanceCategory::query()->lockForUpdate()->findOrFail($category->id);
            if ($current->transactions()->exists()) {
                return false;
            }

            return $current->delete();
        }, 3);

        if (! $deleted) {
            return redirect()->route('finance.categories.index')->withErrors([
                'category' => "Kategori {$category->name} masih dipakai oleh transaksi. Nonaktifkan kategori untuk menyembunyikannya dari formulir baru.",
            ]);
        }

        return redirect()->route('finance.categories.index')->with('success', 'Kategori berhasil dihapus.');
    }
}
