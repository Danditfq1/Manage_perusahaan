<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('employees')->exists()) {
            throw new RuntimeException('Tentukan tarif harian untuk karyawan yang masih punya gaji mingguan sebelum menjalankan migrasi.');
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->renameColumn('weekly_salary', 'daily_salary');
        });
    }

    public function down(): void
    {
        if (DB::table('employees')->exists()) {
            throw new RuntimeException('Gaji harian yang tersimpan memerlukan konversi sebelum migrasi bisa dibalik.');
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->renameColumn('daily_salary', 'weekly_salary');
        });
    }
};
