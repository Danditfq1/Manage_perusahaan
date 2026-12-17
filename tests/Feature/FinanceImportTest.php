<?php

namespace Tests\Feature;

use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\Role;
use App\Models\User;
use App\Support\FinanceImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class FinanceImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_confirms_an_import_and_skips_previously_imported_ids(): void
    {
        $finance = $this->userWithRole(Role::FINANCE);
        $this->actingAs($finance)->get(route('finance.import.index'))->assertOk();

        $rows = [
            ['bca-opening', '2026-06-23', 'Saldo Awal', null, 'Kas Awal', 45000000, 'Rekening', null],
            ['bca-withdrawal', '2026-07-01', 'Pengeluaran', 'Tarik Cash', 'Tarik Cash', 5000000, 'Rekening', null],
        ];

        $preview = $this->followingRedirects()->post(route('finance.import.preview'), ['workbook' => $this->workbook($rows)])
            ->assertOk()
            ->assertSee('2 transaksi baru')
            ->assertSee('Rp 40.000.000');

        $this->assertDatabaseCount('finance_transactions', 0);

        $this->post(route('finance.import.store'), ['token' => $preview->viewData('token')])
            ->assertRedirect(route('finance.history', ['range' => 'all']));

        $this->assertDatabaseCount('finance_transactions', 2);
        $this->assertDatabaseHas('finance_transactions', [
            'import_source_id' => 'bca-withdrawal',
            'type' => FinanceTransaction::EXPENSE,
            'scope' => null,
            'method' => 'bank',
            'from_method' => null,
            'to_method' => null,
            'amount' => 5000000,
            'user_id' => $finance->id,
        ]);

        $this->followingRedirects()->post(route('finance.import.preview'), ['workbook' => $this->workbook($rows)])
            ->assertOk()
            ->assertSee('2 transaksi sudah pernah diimpor.')
            ->assertDontSee('Simpan 2 transaksi');
    }

    public function test_finance_staff_can_review_and_edit_transactions_on_later_preview_pages(): void
    {
        $this->actingAs($this->userWithRole(Role::FINANCE));
        FinanceCategory::create(['type' => 'expense', 'name' => 'Biaya yang sudah ada']);
        $rows = [];
        for ($number = 1; $number <= 27; $number++) {
            $rows[] = ["bca-{$number}", '2026-07-01', 'Pengeluaran', 'Tarik Cash', "Catatan {$number}", 1000, 'Rekening', null];
        }

        $this->post(route('finance.import.preview'), ['workbook' => $this->workbook($rows)])
            ->assertRedirect(route('finance.import.index'));

        $this->get(route('finance.import.index'))->assertOk()
            ->assertSee('Catatan 25')
            ->assertDontSee('Catatan 27');

        $previewPage = route('finance.import.index', ['page' => 2]);
        $this->get($previewPage)->assertOk()->assertSee('Catatan 27');

        $editUrl = route('finance.import.edit', ['source' => 'bca-27', 'page' => 2]);
        $updateUrl = route('finance.import.update', ['source' => 'bca-27', 'page' => 2]);
        $token = $this->get($editUrl)->assertOk()->assertSee('Catatan 27')->assertSee('Biaya yang sudah ada')->viewData('token');
        $this->get(route('finance.import.edit', ['source' => 'missing']))->assertNotFound();

        $updated = [
            'token' => $token,
            'date' => '2026-07-02',
            'type' => 'Pengeluaran',
            'category' => 'Biaya yang sudah ada',
            'new_category' => 'Biaya operasional',
            'description' => 'Keterangan diperbaiki',
            'amount' => '3000',
            'method' => 'Rekening',
            'scope' => '',
        ];

        $this->from($editUrl)->post($updateUrl, [...$updated, 'amount' => 0])
            ->assertRedirect($editUrl)
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseMissing('finance_categories', ['name' => 'Biaya operasional']);

        $this->post($updateUrl, $updated)->assertRedirect($previewPage);
        $this->assertDatabaseMissing('finance_categories', ['name' => 'Biaya operasional', 'type' => 'expense']);
        $this->get(route('finance.import.edit', ['source' => 'bca-26']))->assertOk()->assertSee('Biaya operasional');
        $this->get($previewPage)->assertOk()
            ->assertSee('Keterangan diperbaiki')
            ->assertSee('Rp 29.000')
            ->assertDontSee('Catatan 27');

        $this->assertDatabaseCount('finance_transactions', 0);
        $this->post(route('finance.import.store'), ['token' => $token])
            ->assertRedirect(route('finance.history', ['range' => 'all']));

        $this->assertDatabaseCount('finance_transactions', 27);
        $this->assertDatabaseHas('finance_categories', ['name' => 'Biaya operasional', 'type' => 'expense']);
        $this->assertDatabaseHas('finance_transactions', [
            'import_source_id' => 'bca-27',
            'description' => 'Keterangan diperbaiki',
            'scope' => null,
            'amount' => 3000,
        ]);
    }

    public function test_incomplete_excel_rows_can_be_reviewed_and_fixed_before_saving(): void
    {
        $this->actingAs($this->userWithRole(Role::FINANCE));
        $index = route('finance.import.index');
        $rows = [
            ['opening-draft', '2026-06-23', 'Saldo Awal', null, 'Kas Awal', 10000, 'Rekening', null],
        ];
        $pending = [
            [null, null, 'Pemasukan', null, 'Tanggal kosong', null, null, null],
        ];

        $preview = $this->followingRedirects()
            ->post(route('finance.import.preview'), ['workbook' => $this->workbook($rows, $pending)])
            ->assertOk()
            ->assertSee('1 baris perlu diperbaiki')
            ->assertSee('Tanggal kosong');

        $transactions = $preview->viewData('transactions');
        $source = $transactions->last()['import_source_id'];
        $token = $preview->viewData('token');

        $this->from($index)->post(route('finance.import.store'), ['token' => $token])
            ->assertRedirect($index)
            ->assertSessionHasErrors('workbook');
        $this->assertDatabaseCount('finance_transactions', 0);

        $this->get(route('finance.import.edit', ['source' => $source]))
            ->assertOk()
            ->assertSee('Isi tanggal transaksi yang valid.');

        $this->post(route('finance.import.update', ['source' => $source]), [
            'token' => $token,
            'date' => '2026-07-01',
            'type' => 'Pemasukan',
            'description' => 'Tanggal sudah dilengkapi',
            'amount' => '5000',
            'method' => 'Rekening',
        ])->assertRedirect(route('finance.import.index', ['page' => 1]));

        $this->get($index)->assertOk()->assertDontSee('baris perlu diperbaiki');
        $this->assertDatabaseCount('finance_transactions', 0);

        $this->post(route('finance.import.store'), ['token' => $token])
            ->assertRedirect(route('finance.history', ['range' => 'all']));

        $this->assertDatabaseCount('finance_transactions', 2);
        $this->assertDatabaseHas('finance_transactions', [
            'import_source_id' => $source,
            'transaction_date' => '2026-07-01 00:00:00',
            'category_id' => null,
            'scope' => null,
            'amount' => 5000,
        ]);
    }

    public function test_cancel_discards_the_draft_and_its_new_categories(): void
    {
        $this->actingAs($this->userWithRole(Role::FINANCE));
        $index = route('finance.import.index');

        $preview = $this->followingRedirects()
            ->post(route('finance.import.preview'), ['workbook' => $this->workbook([
                ['draft-1', '2026-07-01', 'Pengeluaran', 'Kategori Excel', null, 1000, 'Rekening', null],
            ])])
            ->assertOk();
        $token = $preview->viewData('token');

        $this->post(route('finance.import.update', ['source' => 'draft-1']), [
            'token' => $token,
            'date' => '2026-07-01',
            'type' => 'Pengeluaran',
            'new_category' => 'Kategori batal',
            'amount' => '1000',
            'method' => 'Rekening',
        ])->assertRedirect();

        $this->post(route('finance.import.discard'), ['token' => $token])
            ->assertRedirect($index)
            ->assertSessionMissing('finance_import_preview');

        $this->from($index)->post(route('finance.import.store'), ['token' => $token])
            ->assertSessionHasErrors('workbook');
        $this->assertDatabaseCount('finance_transactions', 0);
        $this->assertDatabaseCount('finance_categories', 0);
    }

    public function test_only_finance_role_can_import_transactions(): void
    {
        $this->actingAs($this->userWithRole(Role::HR));
        $this->get(route('finance.import.index'))->assertForbidden();
        $this->post(route('finance.import.preview'))->assertForbidden();
        $this->post(route('finance.import.store'))->assertForbidden();
        $this->post(route('finance.import.discard'))->assertForbidden();
    }

    public function test_manual_expense_still_requires_a_scope(): void
    {
        $this->actingAs($this->userWithRole(Role::FINANCE));
        $this->post(route('finance.store'), [
            'type' => 'expense',
            'transaction_date' => today()->toDateString(),
            'amount' => 1000,
            'method' => 'bank',
        ])->assertSessionHasErrors('scope');

        $this->assertDatabaseCount('finance_transactions', 0);
    }

    private function workbook(array $rows, array $pending = []): UploadedFile
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->setTitle('Impor')->fromArray([FinanceImport::HEADERS, ...$rows]);
        if ($pending !== []) {
            $book->createSheet()->setTitle('Perlu Tanggal')->fromArray([FinanceImport::HEADERS, ...$pending]);
        }

        ob_start();
        try {
            (new Xlsx($book))->save('php://output');
            $contents = (string) ob_get_contents();
        } finally {
            ob_end_clean();
            $book->disconnectWorksheets();
        }

        return UploadedFile::fake()->createWithContent('transaksi.xlsx', $contents);
    }

    private function userWithRole(string $key): User
    {
        $role = Role::firstOrCreate(['key' => $key], ['name' => ucfirst($key)]);

        return User::factory()->create(['role_id' => $role->id]);
    }
}
