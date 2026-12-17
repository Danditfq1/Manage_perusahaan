<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_payrolls', function (Blueprint $table) {
            $table->unsignedInteger('overtime_hundredths')->default(0);
            $table->unsignedBigInteger('overtime_rate')->default(0);
            $table->unsignedBigInteger('overtime_amount')->default(0);
            $table->unsignedBigInteger('advance_deduction')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('employee_payrolls', function (Blueprint $table) {
            $table->dropColumn(['overtime_hundredths', 'overtime_rate', 'overtime_amount', 'advance_deduction']);
        });
    }
};
