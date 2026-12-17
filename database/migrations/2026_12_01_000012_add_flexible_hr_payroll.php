<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_payrolls', function (Blueprint $table) {
            $table->uuid('reference')->nullable()->unique();
            $table->date('period_end')->nullable();
            $table->unsignedInteger('work_units')->nullable();
            $table->unsignedInteger('overtime_minutes')->nullable();
        });

        Schema::table('employee_attendance', function (Blueprint $table) {
            $table->unsignedTinyInteger('work_units')->default(2);
            $table->unsignedSmallInteger('overtime_minutes')->default(0);
            $table->foreignUuid('payroll_reference')->nullable()
                ->constrained('employee_payrolls', 'reference')->restrictOnDelete();
        });

        foreach (DB::table('employee_payrolls')->orderBy('week_start')->orderBy('employee_id')->lazy() as $payment) {
            $reference = (string) Str::uuid();
            $end = CarbonImmutable::parse($payment->week_start)->addDays(6)->toDateString();

            DB::table('employee_payrolls')->where('employee_id', $payment->employee_id)
                ->where('week_start', $payment->week_start)->update(['reference' => $reference]);

            DB::table('employee_attendance')->where('employee_id', $payment->employee_id)
                ->whereBetween('attendance_date', [$payment->week_start, $end])
                ->update(['payroll_reference' => $reference]);
        }

        Schema::table('employee_payrolls', function (Blueprint $table) {
            $table->dropUnique(['week_start', 'employee_id']);
            $table->index(['employee_id', 'paid_at']);
        });

        Schema::create('employee_cash_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('advance_date');
            $table->unsignedBigInteger('amount');
            $table->string('note', 250)->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['employee_id', 'advance_date']);
        });
    }

    public function down(): void
    {
        if (DB::table('employee_payrolls')->whereNotNull('period_end')->exists()
            || DB::table('employee_cash_advances')->exists()
            || DB::table('employee_attendance')->where('work_units', 1)->orWhere('overtime_minutes', '>', 0)->exists()) {
            throw new RuntimeException('Skema lama tidak mendukung data penggajian fleksibel yang sudah tercatat.');
        }

        Schema::dropIfExists('employee_cash_advances');

        Schema::table('employee_attendance', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payroll_reference');
            $table->dropColumn(['work_units', 'overtime_minutes']);
        });

        Schema::table('employee_payrolls', function (Blueprint $table) {
            $table->dropIndex(['employee_id', 'paid_at']);
            $table->dropUnique(['reference']);
            $table->dropColumn(['reference', 'period_end', 'work_units', 'overtime_minutes']);
            $table->unique(['week_start', 'employee_id']);
        });
    }
};
