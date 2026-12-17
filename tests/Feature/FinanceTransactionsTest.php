<?php

namespace Tests\Feature;

use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Tests\TestCase;

class FinanceTransactionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_staff_can_record_income_expense_and_transfer_with_separate_balances(): void
    {
        $finance = $this->userWithRole(Role::FINANCE);
        $incomeCategory = FinanceCategory::create(['name' => 'Jasa cuci', 'type' => 'income']);
        $expenseCategory = FinanceCategory::create(['name' => 'Bahan', 'type' => 'expense']);

        $this->actingAs($finance)->post(route('finance.store'), [
            'type' => 'income',
            'transaction_date' => today()->toDateString(),
            'amount' => 100000,
            'category_id' => $incomeCategory->id,
            'method' => 'bank',
            'description' => 'Pembayaran pelanggan',
        ])->assertRedirect(route('finance.index'));

        $this->post(route('finance.store'), [
            'type' => 'expense',
            'transaction_date' => today()->toDateString(),
            'amount' => 30000,
            'category_id' => $expenseCategory->id,
            'scope' => 'household',
            'method' => 'cash',
            'description' => 'Belanja rumah',
        ])->assertRedirect(route('finance.index'));

        $this->post(route('finance.store'), [
            'type' => 'transfer',
            'transaction_date' => today()->toDateString(),
            'amount' => 10000,
            'from_method' => 'cash',
            'to_method' => 'bank',
        ])->assertRedirect(route('finance.index'));

        $this->assertDatabaseCount('finance_transactions', 3);
        $this->assertDatabaseHas('finance_transactions', [
            'type' => 'expense',
            'scope' => 'household',
            'amount' => 30000,
        ]);
        $this->assertDatabaseHas('finance_transactions', [
            'type' => 'transfer',
            'from_method' => 'cash',
            'to_method' => 'bank',
            'amount' => 10000,
        ]);

        $this->get(route('finance.index'))
            ->assertOk()
            ->assertSee('Rp 110.000')
            ->assertSee('Rp -40.000')
            ->assertSee('Pengeluaran rumah');
    }

    public function test_opening_balance_updates_balance_without_counting_as_income(): void
    {
        $finance = $this->userWithRole(Role::FINANCE);

        $this->actingAs($finance)->post(route('finance.store'), [
            'type' => 'opening',
            'transaction_date' => today()->toDateString(),
            'amount' => 250000,
            'method' => 'cash',
        ])->assertRedirect(route('finance.index'));

        $this->get(route('finance.index'))
            ->assertOk()
            ->assertSee('Rp 250.000')
            ->assertSee('Rp 0');
    }

    public function test_transfer_must_move_between_different_methods(): void
    {
        $finance = $this->userWithRole(Role::FINANCE);

        $this->actingAs($finance)->post(route('finance.store'), [
            'type' => 'transfer',
            'transaction_date' => today()->toDateString(),
            'amount' => 10000,
            'from_method' => 'cash',
            'to_method' => 'cash',
        ])->assertSessionHasErrors('to_method');

        $this->assertDatabaseCount('finance_transactions', 0);
    }

    public function test_edit_keeps_original_creator_and_records_editor(): void
    {
        $creator = $this->userWithRole(Role::FINANCE);
        $editor = $this->userWithRole(Role::FINANCE);
        $category = FinanceCategory::create(['name' => 'Bahan', 'type' => 'expense', 'is_active' => true]);
        $transaction = FinanceTransaction::create([
            'transaction_date' => today()->toDateString(),
            'type' => 'expense',
            'scope' => 'company',
            'category_id' => $category->id,
            'amount' => 10000,
            'method' => 'cash',
            'user_id' => $creator->id,
        ]);
        $category->update(['is_active' => false]);

        $this->actingAs($editor)->put(route('finance.update', $transaction), [
            'type' => 'expense',
            'transaction_date' => today()->toDateString(),
            'amount' => 15000,
            'category_id' => $category->id,
            'scope' => 'company',
            'method' => 'cash',
        ])->assertRedirect(route('finance.history', ['range' => 'month', 'date' => today()->toDateString()]));

        $this->assertDatabaseHas('finance_transactions', [
            'id' => $transaction->id,
            'amount' => 15000,
            'user_id' => $creator->id,
            'updated_by' => $editor->id,
        ]);

        $this->get(route('finance.history'))->assertSee('Diubah oleh '.$editor->name);
    }

    public function test_only_finance_staff_can_access_finance_pages(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        $this->actingAs($admin)
            ->get(route('finance.index'))
            ->assertForbidden();
    }

    public function test_finance_history_contains_the_popup_and_reopens_it_after_validation(): void
    {
        $this->actingAs($this->userWithRole(Role::FINANCE))
            ->get(route('finance.history'))
            ->assertOk()
            ->assertSee('data-transaction-dialog', false)
            ->assertSee('Tujuan pengeluaran');

        $this->followingRedirects()->from(route('finance.history'))->post(route('finance.store'), [
            'transaction_popup' => '1',
            'type' => 'transfer',
        ])->assertOk()
            ->assertSee('data-reopen', false)
            ->assertSee('data-error-step="3"', false);
    }

    public function test_large_proof_is_compressed_and_only_finance_staff_can_download_it(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD diperlukan untuk menguji kompresi gambar.');
        }

        Storage::fake('local');
        $finance = $this->userWithRole(Role::FINANCE);
        $largeImage = UploadedFile::fake()->image('bukti.png', 500, 300);
        file_put_contents($largeImage->getPathname(), str_repeat("\0", 220 * 1024), FILE_APPEND);

        $this->actingAs($finance)->post(route('finance.store'), [
            'type' => 'opening',
            'transaction_date' => today()->toDateString(),
            'amount' => 20000,
            'method' => 'cash',
            'proof' => $largeImage,
        ])->assertRedirect(route('finance.index'));

        $transaction = FinanceTransaction::firstOrFail();
        $oldPath = $transaction->proof_path;
        $disk = Storage::disk('local');
        $disk->assertExists($oldPath);
        $this->assertLessThanOrEqual(200 * 1024, $disk->size($oldPath));
        $this->assertSame('image/jpeg', getimagesize($disk->path($oldPath))['mime']);
        $this->get(route('finance.proof', $transaction))->assertDownload('bukti-'.$transaction->id.'.jpg');
        $this->get(route('finance.history'))->assertSee('Unduh bukti');

        $attributes = [
            'type' => 'opening',
            'transaction_date' => today()->toDateString(),
            'amount' => 30000,
            'method' => 'cash',
        ];
        $this->put(route('finance.update', $transaction), $attributes)->assertRedirect(route('finance.history', ['range' => 'month', 'date' => today()->toDateString()]));
        $this->assertSame($oldPath, $transaction->refresh()->proof_path);

        $this->put(route('finance.update', $transaction), [
            ...$attributes,
            'proof' => UploadedFile::fake()->image('pengganti.png'),
        ])->assertRedirect(route('finance.history', ['range' => 'month', 'date' => today()->toDateString()]));
        $disk->assertMissing($oldPath);
        $disk->assertExists($transaction->refresh()->proof_path);

        $this->actingAs($this->userWithRole(Role::HR))
            ->get(route('finance.proof', $transaction))
            ->assertForbidden();
    }

    public function test_non_image_proof_is_rejected_without_creating_a_transaction(): void
    {
        Storage::fake('local');

        $this->actingAs($this->userWithRole(Role::FINANCE))->from(route('finance.create'))
            ->post(route('finance.store'), [
                'type' => 'opening',
                'transaction_date' => today()->toDateString(),
                'amount' => 20000,
                'method' => 'cash',
                'proof' => UploadedFile::fake()->createWithContent('bukti.txt', 'ini bukan gambar'),
            ])->assertSessionHasErrors('proof');

        $this->assertDatabaseCount('finance_transactions', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_history_is_separate_and_filters_each_calendar_range(): void
    {
        $finance = $this->userWithRole(Role::FINANCE);
        $records = [
            'Hari pilihan' => '2026-11-11',
            'Senin pekan pilihan' => '2026-11-09',
            'Minggu pekan pilihan' => '2026-11-15',
            'Bulan pilihan' => '2026-11-01',
            'Tahun pilihan' => '2026-01-01',
            'Tahun sebelumnya' => '2025-12-31',
        ];

        foreach ($records as $description => $date) {
            FinanceTransaction::create([
                'transaction_date' => $date,
                'type' => 'opening',
                'amount' => 10000,
                'method' => 'cash',
                'description' => $description,
                'user_id' => $finance->id,
            ]);
        }

        $this->actingAs($finance)->get(route('finance.index'))
            ->assertOk()
            ->assertSee('Riwayat transaksi')
            ->assertDontSee('Hari pilihan');

        $expectedCounts = ['day' => 1, 'week' => 3, 'month' => 4, 'year' => 5, 'all' => 6];
        foreach ($expectedCounts as $range => $count) {
            $history = $this->get(route('finance.history', ['range' => $range, 'date' => '2026-11-11']))
                ->assertOk()
                ->assertSee('Ekspor PDF')
                ->assertSee('Saldo keseluruhan')
                ->assertSee('Rp 60.000');

            $visible = $history->viewData('transactions')->pluck('description')->all();
            $this->assertEqualsCanonicalizing(array_slice(array_keys($records), 0, $count), $visible);
        }

        $this->get(route('finance.history', ['range' => 'all', 'type' => 'expense']))
            ->assertOk()
            ->assertSee('Belum ada transaksi yang cocok');
    }

    public function test_finance_staff_can_download_filtered_history_pdf(): void
    {
        $finance = $this->userWithRole(Role::FINANCE);

        FinanceTransaction::create([
            'transaction_date' => '2026-11-11',
            'type' => 'opening',
            'amount' => 10000,
            'method' => 'cash',
            'user_id' => $finance->id,
        ]);

        $response = $this->actingAs($finance)
            ->get(route('finance.history.pdf', ['range' => 'day', 'date' => '2026-11-11', 'type' => 'opening']));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="riwayat-transaksi-serajaya.pdf"');
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        $this->actingAs($this->userWithRole(Role::HR));
        $this->get(route('finance.history'))->assertForbidden();
        $this->get(route('finance.history.pdf'))->assertForbidden();
    }

    public function test_history_can_start_a_transaction_and_save_a_formatted_rupiah_amount(): void
    {
        $finance = $this->userWithRole(Role::FINANCE);
        $date = '2026-11-11';
        $history = route('finance.history', ['range' => 'day', 'date' => $date]);
        $this->actingAs($finance)->get($history)
            ->assertOk()
            ->assertSee('data-open-transaction', false)
            ->assertSee('name="transaction_origin" value="history"', false);

        $this->from($history)->post(route('finance.store'), [
            'type' => 'opening',
            'transaction_date' => $date,
            'amount' => '400.000',
            'method' => 'bank',
            'transaction_popup' => '1',
            'transaction_origin' => 'history',
        ])->assertRedirect(route('finance.history', ['range' => 'month', 'date' => $date]));

        $this->assertDatabaseHas('finance_transactions', ['amount' => 400000, 'method' => 'bank']);

        $this->get($history)->assertOk()
            ->assertSee('Rp 400.000')
            ->assertSee('Simpan transaksi')
            ->assertDontSee('Simpan perubahan');

        $this->followingRedirects()->from($history)->post(route('finance.store'), [
            'type' => 'opening',
            'transaction_date' => $date,
            'amount' => '40.00',
            'method' => 'bank',
            'transaction_popup' => '1',
            'transaction_origin' => 'history',
        ])->assertOk()->assertSee('data-reopen', false);

        $this->assertDatabaseCount('finance_transactions', 1);
    }

    public function test_dashboard_compares_each_month_and_filters_expenses_only(): void
    {
        $finance = $this->userWithRole(Role::FINANCE);
        $records = [
            ['2026-09-30', 'income', null, 100],
            ['2026-10-31', 'income', null, 300],
            ['2026-09-30', 'expense', 'household', 100],
            ['2026-10-31', 'expense', 'household', 30],
            ['2026-09-01', 'expense', 'company', 20],
            ['2026-10-01', 'expense', 'company', 90],
            ['2026-10-20', 'expense', null, 40],
            ['2026-11-01', 'expense', null, 999],
            ['2026-10-01', 'opening', null, 999],
        ];

        foreach ($records as [$date, $type, $scope, $amount]) {
            FinanceTransaction::create([
                'transaction_date' => $date,
                'type' => $type,
                'scope' => $scope,
                'amount' => $amount,
                'method' => 'bank',
                'user_id' => $finance->id,
            ]);
        }

        $this->actingAs($finance);
        $expenseTotals = ['all' => [160, 120], 'household' => [30, 100], 'company' => [90, 20]];
        foreach ($expenseTotals as $scope => [$current, $previous]) {
            $response = $this->get(route('finance.index', ['period' => '2026-10', 'scope' => $scope]))
                ->assertOk()
                ->assertSee('Ringkasan keuangan')
                ->assertSee('Oktober 2026 dibanding September 2026')
                ->assertSee('finance-metrics-grid', false)
                ->assertSee('Uang tunai')
                ->assertSee('Pengeluaran perusahaan')
                ->assertSee('dashboard-scope', false)
                ->assertSee('Semua pengeluaran')
                ->assertSee('Pengeluaran rumah')
                ->assertSee('Pengeluaran perusahaan')
                ->assertDontSee('Catat transaksi')
                ->assertDontSee('Lihat riwayat');

            $trends = $response->viewData('trends');
            $this->assertSame($scope, $response->viewData('scope'));
            $this->assertSame([300, 100], [$trends[0]['current'], $trends[0]['previous']]);
            $this->assertSame([$current, $previous], [$trends[1]['current'], $trends[1]['previous']]);
        }
    }

    public function test_category_settings_groups_expenses_and_income_and_keeps_import_in_history(): void
    {
        FinanceCategory::create(['name' => 'Bahan produksi', 'type' => 'expense']);
        FinanceCategory::create(['name' => 'Jasa pelanggan', 'type' => 'income']);

        $this->actingAs($this->userWithRole(Role::FINANCE))
            ->get(route('finance.categories.index'))
            ->assertOk()
            ->assertSeeInOrder(['Setting Kategori', 'Pengeluaran', 'Bahan produksi', 'Pendapatan', 'Jasa pelanggan'])
            ->assertDontSee('Impor Excel');

        $this->get(route('finance.history'))->assertOk()->assertSee('Impor Excel');
    }

    public function test_finance_staff_can_delete_only_categories_without_transactions(): void
    {
        $finance = $this->userWithRole(Role::FINANCE);
        $unused = FinanceCategory::create(['name' => 'Kategori kosong', 'type' => 'income']);
        $used = FinanceCategory::create(['name' => 'Kategori terpakai', 'type' => 'expense']);
        $transaction = FinanceTransaction::create([
            'transaction_date' => today()->toDateString(),
            'type' => 'expense',
            'category_id' => $used->id,
            'amount' => 10000,
            'method' => 'bank',
            'user_id' => $finance->id,
        ]);

        $this->actingAs($finance)->get(route('finance.categories.index'))
            ->assertSee('data-confirm-category-delete="Kategori kosong"', false)
            ->assertDontSee('data-confirm-category-delete="Kategori terpakai"', false);

        $this->followingRedirects()->delete(route('finance.categories.destroy', $used))
            ->assertOk()
            ->assertSee('data-sweet-alert="error"', false)
            ->assertSee('Kategori Kategori terpakai masih dipakai oleh transaksi.');

        $this->assertModelExists($used);
        $this->assertSame($used->id, $transaction->refresh()->category_id);

        $this->delete(route('finance.categories.destroy', $unused))
            ->assertRedirect(route('finance.categories.index'))
            ->assertSessionHas('success');
        $this->assertModelMissing($unused);
    }

    public function test_excel_exports_filtered_rows_with_an_unfiltered_current_summary(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 10:00:00', 'Asia/Jakarta'));
        $finance = $this->userWithRole(Role::FINANCE);
        $base = ['user_id' => $finance->id, 'transaction_date' => '2026-11-15'];

        foreach ([
            ['type' => 'opening', 'method' => 'cash', 'amount' => 100, 'transaction_date' => '2026-09-01'],
            ['type' => 'income', 'method' => 'bank', 'amount' => 300],
            ['type' => 'expense', 'method' => 'bank', 'amount' => 100, 'scope' => 'household'],
            ['type' => 'transfer', 'from_method' => 'bank', 'to_method' => 'cash', 'amount' => 50],
            [
                'type' => 'expense', 'method' => 'cash', 'amount' => 20, 'scope' => 'company',
                'transaction_date' => '2026-10-01', 'description' => '=1+1',
            ],
        ] as $attributes) {
            FinanceTransaction::create([...$base, ...$attributes]);
        }

        $filters = ['range' => 'day', 'date' => '2026-10-01', 'scope' => 'company'];
        $this->actingAs($finance)->get(route('finance.history', $filters))->assertOk()->assertSee('Ekspor Excel');

        $response = $this->get(route('finance.history.excel', $filters))
            ->assertOk()
            ->assertDownload('riwayat-transaksi-serajaya.xlsx')
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $file = tmpfile();
        try {
            fwrite($file, $response->streamedContent());
            $workbook = (new Xlsx)->load(stream_get_meta_data($file)['uri']);
            $summary = $workbook->getSheetByName('Ringkasan');
            $history = $workbook->getSheetByName('Riwayat');
            $this->assertSame([[130], [150], [280], [300], [100]], $summary->rangeToArray('B5:B9', null, false, false));
            $this->assertSame('Ringkasan', $workbook->getActiveSheet()->getTitle());
            $this->assertSame(5, $history->getHighestDataRow());
            $this->assertSame('=1+1', $history->getCell('F5')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $history->getCell('F5')->getDataType());
            $this->assertSame(-20, $history->getCell('G5')->getValue());
            $workbook->disconnectWorksheets();
        } finally {
            fclose($file);
        }

        $this->actingAs($this->userWithRole(Role::HR))
            ->get(route('finance.history.excel', $filters))->assertForbidden();
    }

    public function test_exports_can_select_one_month_or_an_inclusive_month_range(): void
    {
        $finance = $this->userWithRole(Role::FINANCE);
        $this->actingAs($finance);

        foreach (['2026-08-31', '2026-09-01', '2026-10-31', '2026-11-01'] as $date) {
            FinanceTransaction::create([
                'user_id' => $finance->id,
                'transaction_date' => $date,
                'type' => $date === '2026-10-31' ? 'expense' : 'income',
                'method' => 'bank',
                'amount' => 1000,
                'description' => 'Tanggal '.$date,
            ]);
        }

        $this->get(route('finance.history'))->assertOk()
            ->assertSee('name="start_month"', false)
            ->assertSee('name="end_month"', false);

        foreach ([
            [['start_month' => '2026-09'], ['Tanggal 2026-09-01'], [1000, 0]],
            [['start_month' => '2026-09', 'end_month' => '2026-10'], ['Tanggal 2026-10-31', 'Tanggal 2026-09-01'], [1000, 1000]],
        ] as [$months, $expected, $totals]) {
            $filters = [...$months, 'range' => 'day', 'date' => '2026-11-01'];
            $response = $this->get(route('finance.history.excel', $filters))->assertOk();
            $file = tmpfile();
            try {
                fwrite($file, $response->streamedContent());
                $book = (new Xlsx)->load(stream_get_meta_data($file)['uri']);
                $history = $book->getSheetByName('Riwayat');
                $descriptions = $history->rangeToArray('F5:F'.$history->getHighestDataRow(), null, false, false);
                $this->assertSame($expected, array_column($descriptions, 0));
                $summary = $book->getSheetByName('Ringkasan');
                $this->assertSame($totals, array_column($summary->rangeToArray('B8:B9', null, false, false), 0));
                $this->assertSame(2000, $summary->getCell('B7')->getValue());
                $book->disconnectWorksheets();
            } finally {
                fclose($file);
            }

            $pdfFilename = isset($months['end_month'])
                ? 'riwayat-transaksi-serajaya-2026-09_sampai_2026-10.pdf'
                : 'riwayat-transaksi-serajaya-2026-09.pdf';

            $this->get(route('finance.history.pdf', $filters))->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Content-Disposition', 'attachment; filename="'.$pdfFilename.'"');
        }

        $this->from(route('finance.history'))->get(route('finance.history.pdf', ['end_month' => '2026-10']))
            ->assertSessionHasErrors('start_month');
        $this->from(route('finance.history'))->get(route('finance.history.excel', ['start_month' => '2026-11', 'end_month' => '2026-10']))
            ->assertSessionHasErrors('end_month');
    }

    public function test_dashboard_shows_all_twelve_months_and_totals_for_the_selected_year(): void
    {
        $finance = $this->userWithRole(Role::FINANCE);
        $items = [
            ['2025-01-01', 'income', null, 500000],
            ['2025-01-31', 'expense', 'household', 100000],
            ['2025-01-31', 'expense', 'company', 50000],
            ['2025-12-31', 'expense', null, 200000],
            ['2025-12-31', 'opening', null, 1000000],
            ['2025-12-31', 'transfer', null, 75000],
            ['2026-01-01', 'income', null, 2000000],
        ];

        foreach ($items as [$date, $type, $scope, $amount]) {
            FinanceTransaction::create([
                'user_id' => $finance->id,
                'transaction_date' => $date,
                'type' => $type,
                'amount' => $amount,
                'scope' => $scope,
                'method' => $type === 'transfer' ? null : 'bank',
                'from_method' => $type === 'transfer' ? 'bank' : null,
                'to_method' => $type === 'transfer' ? 'cash' : null,
            ]);
        }

        $response = $this->actingAs($finance)
            ->get(route('finance.index', ['year' => 2025, 'period' => '2025-01', 'scope' => 'household']))
            ->assertOk()
            ->assertSee('Grafik batang perbandingan pemasukan dan pengeluaran setiap bulan tahun 2025')
            ->assertDontSee('Lihat tabel')
            ->assertSee('Tampilkan atau sembunyikan rincian tahunan')
            ->assertSee('Januari: pemasukan Rp 500.000, pengeluaran Rp 150.000')
            ->assertSee('finance-chart-bar-income', false)
            ->assertSee('finance-chart-bar-expense', false)
            ->assertSeeInOrder(['Rekap tahunan', 'Januari', 'Februari', 'Desember', 'Total 2025']);

        $report = $response->viewData('yearlyTotals');
        $this->assertCount(12, $report['months']);
        $this->assertSame(['label' => 'Januari', 'income' => 500000, 'expense' => 150000, 'difference' => 350000], $report['months'][0]);
        $this->assertSame(['label' => 'Februari', 'income' => 0, 'expense' => 0, 'difference' => 0], $report['months'][1]);
        $this->assertSame(['label' => 'Desember', 'income' => 0, 'expense' => 200000, 'difference' => -200000], $report['months'][11]);
        $this->assertSame(['income' => 500000, 'expense' => 350000, 'difference' => 150000], $report['totals']);
    }

    private function userWithRole(string $key): User
    {
        $role = Role::firstOrCreate(
            ['key' => $key],
            ['name' => ucfirst($key)],
        );

        return User::factory()->create(['role_id' => $role->id]);
    }
}
