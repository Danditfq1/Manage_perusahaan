<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HrPayrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_flexible_payments_cover_only_unpaid_dates_and_issue_a_slip(): void
    {
        $employee = $this->startHr();
        $show = route('hr.payroll.show', $employee);
        $store = route('hr.payroll.store', $employee);
        $this->get(route('hr.payroll.index'))->assertOk()->assertSee('Tinjau');

        $this->setAttendance($employee, '2026-11-25', 2);
        $this->setAttendance($employee, '2026-11-29', 1, 2, 30);
        $this->setAttendance($employee, '2026-12-01', 1);
        $this->setAttendance($employee, '2026-12-02', 2);
        $this->post(route('hr.payroll.attendance', $employee), [
            'date' => '2026-12-02', 'work_units' => 2, 'remove' => '1',
        ])->assertRedirect();
        $this->assertDatabaseMissing('employee_attendance', ['attendance_date' => '2026-12-02']);

        $first = $this->review($employee, '2026-11-25', '2026-12-01', '2 hari');
        $this->setAttendance($employee, '2026-12-01', 2);
        $this->from($show)->post($store, $first)->assertSessionHasErrors('payroll');
        $first = $this->review($employee, '2026-11-25', '2026-12-01', '2,5 hari');

        $this->post($store, $first)->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('payroll_download');
        $payment = DB::table('employee_payrolls')->first();
        $this->assertSame(250000, (int) $payment->amount);
        $this->assertSame(150, (int) $payment->overtime_minutes);
        $this->assertDatabaseCount('employee_payrolls', 1);
        $this->get($show.'?month=2026-11')->assertOk()->assertSee('is-paid', false)->assertSee('Unduh ulang slip PDF');
        $this->get(route('hr.payroll.slip', [$employee, $payment->reference]))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->from($show)->post($store, $first)->assertSessionHasErrors('payroll');
        $this->from($show)->post(route('hr.payroll.attendance', $employee), [
            'date' => '2026-12-01', 'work_units' => 1,
        ])->assertSessionHasErrors('date');
        $this->post(route('hr.attendance.store', $employee), [
            'week' => '2026-11-30', 'attendance' => [1 => 0],
        ])->assertRedirect();
        $this->assertDatabaseHas('employee_attendance', [
            'attendance_date' => '2026-12-01', 'work_units' => 2, 'payroll_reference' => $payment->reference,
        ]);

        $this->setAttendance($employee, '2026-12-03', 2);
        $second = $this->review($employee, '2026-11-25', '2026-12-03', '1 hari');
        $this->post($store, $second)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('employee_payrolls', [
            'week_start' => '2026-11-25', 'period_end' => '2026-12-03', 'amount' => 75000,
        ]);
        $this->assertDatabaseCount('employee_payrolls', 2);
        $this->assertDatabaseHas('employee_attendance', [
            'attendance_date' => '2026-12-01', 'payroll_reference' => $payment->reference,
        ]);
        $this->get(route('hr.dashboard', ['week' => '2026-12-04']))->assertViewHas('paidWeeklyTotal', 325000);

        $finance = Role::create(['key' => Role::FINANCE, 'name' => 'Finance']);
        $this->actingAs(User::factory()->create(['role_id' => $finance->id]));
        $this->get($show)->assertForbidden();
        $this->get(route('hr.payroll.slip', [$employee, $payment->reference]))->assertForbidden();
        $this->post($store, $second)->assertForbidden();
    }

    public function test_cash_advance_can_be_deferred_and_deducted_in_parts(): void
    {
        $employee = $this->startHr();
        $show = route('hr.payroll.show', $employee);
        $store = route('hr.payroll.store', $employee);
        $this->post(route('hr.payroll.advance', $employee), [
            'advance_date' => '2026-11-28', 'advance_amount' => '40.000', 'note' => 'Kasbon operasional',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->setAttendance($employee, '2026-11-29', 2);
        $first = $this->review($employee, '2026-11-29', '2026-11-29', '1 hari');
        $this->from($show)->post($store, [...$first, 'advance_deduction' => '40.001'])
            ->assertSessionHasErrors('advance_deduction');
        $this->post($store, $first)->assertRedirect()->assertSessionHasNoErrors();
        $this->get($show)->assertViewHas('advanceBalance', 40000)->assertSee('Kasbon operasional');

        $this->setAttendance($employee, '2026-12-01', 1);
        $second = $this->review($employee, '2026-12-01', '2026-12-01', '0,5 hari');
        $this->post($store, [...$second, 'advance_deduction' => '30.000'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('employee_payrolls', ['advance_deduction' => 30000, 'amount' => 7500]);
        $this->get($show)->assertViewHas('advanceBalance', 10000);
    }

    public function test_payroll_uses_the_configured_half_day_rate_and_refreshes_a_stale_review(): void
    {
        $employee = $this->startHr();
        $this->setAttendance($employee, '2026-12-01', 2);
        $this->setAttendance($employee, '2026-12-02', 1);
        $range = ['from' => '2026-12-01', 'to' => '2026-12-02'];
        $store = route('hr.payroll.store', $employee);
        $show = route('hr.payroll.show', [$employee, ...$range]);

        $original = $this->get($show)->assertOk()->assertSee('Rp 112.500')->viewData('review');
        $employee->update(['half_day_salary' => 45000]);
        $this->from($show)->post($store, [...$range, 'review' => $original['signature']])
            ->assertSessionHasErrors('payroll');

        $updated = $this->get($show)->assertOk()->assertSee('Rp 120.000')->viewData('review');
        $this->post($store, [...$range, 'review' => $updated['signature']])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('employee_payrolls', ['employee_id' => $employee->id, 'amount' => 120000]);
    }

    private function startHr(): Employee
    {
        $this->travelTo(now()->setDate(2026, 12, 4)->setTime(12, 0));
        $role = Role::create(['key' => Role::HR, 'name' => 'HR']);
        $this->actingAs(User::factory()->create(['role_id' => $role->id]));

        return Employee::create([
            'name' => 'Ayu Contoh',
            'address' => 'Bandung',
            'position' => 'Operator',
            'joined_month' => '2026-11-01',
            'daily_salary' => 75000,
            'overtime_pay' => 25000,
        ]);
    }

    private function setAttendance(Employee $employee, string $date, int $units, int $hours = 0, int $minutes = 0): void
    {
        $this->post(route('hr.payroll.attendance', $employee), [
            'date' => $date, 'work_units' => $units, 'overtime_hours' => $hours, 'overtime_minutes' => $minutes,
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    private function review(Employee $employee, string $from, string $to, string $days): array
    {
        $response = $this->get(route('hr.payroll.show', compact('employee', 'from', 'to')))
            ->assertOk()->assertSee($days);

        return ['from' => $from, 'to' => $to, 'review' => $response->viewData('review')['signature']];
    }
}
