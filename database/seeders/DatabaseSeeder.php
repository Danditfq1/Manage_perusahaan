<?php

namespace Database\Seeders;

use App\Models\FinanceCategory;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        foreach ([
            Role::ADMIN => 'Admin',
            Role::FINANCE => 'Staff Keuangan',
            Role::HR => 'Staff HR',
            Role::OPERATIONS => 'Staff Operasional',
        ] as $key => $name) {
            Role::updateOrCreate(['key' => $key], ['name' => $name]);
        }

        foreach ([
            ['name' => 'Jasa pencucian', 'type' => 'income'],
            ['name' => 'Pendapatan lain-lain', 'type' => 'income'],
            ['name' => 'Operasional', 'type' => 'expense'],
            ['name' => 'Bahan dan perlengkapan', 'type' => 'expense'],
            ['name' => 'Listrik dan air', 'type' => 'expense'],
            ['name' => 'Transportasi', 'type' => 'expense'],
            ['name' => 'Gaji', 'type' => 'expense'],
            ['name' => 'Pengeluaran lain-lain', 'type' => 'expense'],
        ] as $category) {
            FinanceCategory::updateOrCreate(
                ['name' => $category['name'], 'type' => $category['type']],
                ['is_active' => true],
            );
        }
    }
}
