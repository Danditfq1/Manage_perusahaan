<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrEmployeesTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_can_record_an_employee_and_view_their_pay(): void
    {
        $this->actingAs($this->userWithRole(Role::HR));
        $this->get(route('home'))->assertRedirect(route('hr.dashboard'));
        $this->get(route('hr.employees.index'))->assertOk()->assertSee('Belum ada data karyawan');

        $this->post(route('hr.employees.store'), [
            'name' => 'Ayu Contoh',
            'address' => 'Jalan Melati 10, Bandung',
            'joined_month' => '2026-11',
            'position' => 'Operator',
            'daily_salary' => '500.000',
            'overtime_pay' => '25.000',
        ])->assertRedirect(route('hr.employees.index'))->assertSessionHas('success');

        $employee = Employee::firstOrFail();
        $this->assertSame('2026-11-01', $employee->joined_month->toDateString());
        $this->assertSame(500000, $employee->daily_salary);
        $this->assertSame(25000, $employee->overtime_pay);
        $this->get(route('hr.employees.index'))->assertOk()
            ->assertSee('Ayu Contoh')
            ->assertSee('Jalan Melati 10')
            ->assertSee('November 2026')
            ->assertSee('Operator')
            ->assertSee('Rp 500.000')
            ->assertSee('Rp 25.000');
    }

    public function test_employee_forms_open_in_dialogs_and_can_edit_the_optional_half_day_rate(): void
    {
        $this->actingAs($this->userWithRole(Role::HR));
        $list = route('hr.employees.index');
        $add = route('hr.employees.index', ['tambah' => 1]);

        $this->get($list)->assertDontSee('id="hr-employee-dialog"', false);
        $this->get($add)->assertOk()->assertSee('id="hr-employee-dialog"', false);
        $data = [
            'name' => 'Budi Contoh',
            'address' => 'Bandung',
            'joined_month' => '2026-11',
            'position' => 'Operator',
            'daily_salary' => '75.000',
            'half_day_salary' => '45.000',
            'overtime_pay' => '25.000',
        ];
        $this->post(route('hr.employees.store'), $data)->assertRedirect($list);
        $employee = Employee::firstOrFail();
        $this->assertSame(45000, $employee->half_day_salary);

        $edit = route('hr.employees.index', ['ubah' => $employee->id]);
        $update = route('hr.employees.update', $employee);
        $this->get($edit)->assertOk()->assertSee('Ubah data karyawan')->assertSee('value="45000"', false);
        $this->get($edit.'&popup=1')->assertOk()
            ->assertSee('id="hr-employee-dialog"', false)
            ->assertSee('value="45000"', false)
            ->assertDontSee('<!DOCTYPE html>', false);
        $this->from($edit)->patch($update, [...$data, 'half_day_salary' => -1])
            ->assertRedirect($edit)->assertSessionHasErrors('half_day_salary');
        $this->patch($update, [...$data, 'position' => 'Supervisor', 'half_day_salary' => ''])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame('Supervisor', $employee->refresh()->position);
        $this->assertNull($employee->half_day_salary);
        $this->get($list)->assertDontSee('Setengah hari')->assertSee('Supervisor');

        $this->actingAs($this->userWithRole(Role::FINANCE))->patch($update, $data)->assertForbidden();
    }

    public function test_invalid_employee_data_is_rejected(): void
    {
        $this->actingAs($this->userWithRole(Role::HR))->from(route('hr.employees.index'))
            ->post(route('hr.employees.store'), [
                'joined_month' => '2026-14',
                'daily_salary' => '1.00',
                'overtime_pay' => -1,
            ])->assertRedirect(route('hr.employees.index'))
            ->assertSessionHasErrors(['name', 'address', 'joined_month', 'position', 'daily_salary', 'overtime_pay']);

        $this->assertDatabaseCount('employees', 0);
    }

    public function test_employee_data_is_accessible_only_to_hr(): void
    {
        $this->get(route('hr.employees.index'))->assertRedirect(route('login'));
        $this->post(route('hr.employees.store'))->assertRedirect(route('login'));

        $this->actingAs($this->userWithRole(Role::FINANCE));
        $this->get(route('hr.employees.index'))->assertForbidden();
        $this->post(route('hr.employees.store'))->assertForbidden();
    }

    public function test_hr_dashboard_totals_all_employee_daily_salaries(): void
    {
        $this->actingAs($this->userWithRole(Role::HR));
        $this->get(route('hr.dashboard'))->assertOk()->assertSee('Rp 0');

        foreach ([500000, 650000] as $salary) {
            Employee::create([
                'name' => 'Karyawan '.$salary,
                'address' => 'Bandung',
                'joined_month' => '2026-11-01',
                'position' => 'Operator',
                'daily_salary' => $salary,
                'overtime_pay' => 25000,
            ]);
        }

        $this->get(route('hr.dashboard'))->assertOk()
            ->assertViewHas('employeeCount', 2)
            ->assertViewHas('dailyTotal', 1150000)
            ->assertSee('Rp 1.150.000');

        $this->actingAs($this->userWithRole(Role::FINANCE))
            ->get(route('hr.dashboard'))->assertForbidden();
    }

    public function test_hr_can_confirm_and_update_attendance_for_each_employee_and_week(): void
    {
        $this->actingAs($this->userWithRole(Role::HR));
        $employeeData = [
            'address' => 'Bandung',
            'position' => 'Operator',
            'joined_month' => '2026-11-01',
            'daily_salary' => 75000,
            'overtime_pay' => 0,
        ];
        $employee = Employee::create(['name' => 'Ayu Contoh', ...$employeeData]);
        $other = Employee::create(['name' => 'Dian Contoh', ...$employeeData]);
        $week = ['week' => '2026-11-23', 'page' => 1];
        $url = route('hr.attendance.store', $employee);

        $this->get(route('hr.dashboard', ['week' => '2026-11-25']))
            ->assertOk()
            ->assertSeeInOrder(['Senin', '23/11', 'Minggu', '29/11'])
            ->assertSee('data-confirm-attendance="Ayu Contoh"', false);

        $this->post($url, [...$week, 'present_days' => [0, 2, 6]])
            ->assertRedirect(route('hr.dashboard', $week))
            ->assertSessionHas('success');
        $this->post(route('hr.attendance.store', $other), [...$week, 'present_days' => [0]])->assertRedirect();
        $this->post($url, ['week' => '2026-11-30', 'present_days' => [0]])->assertRedirect();

        $response = $this->get(route('hr.dashboard', $week))->assertOk();
        $this->assertSame(['2026-11-23', '2026-11-25', '2026-11-29'], $response->viewData('attendance')->get($employee->id)->keys()->sort()->values()->all());

        $this->post($url, [...$week, 'present_days' => [2]])->assertRedirect();
        $this->assertDatabaseMissing('employee_attendance', ['employee_id' => $employee->id, 'attendance_date' => '2026-11-23']);
        $this->assertDatabaseHas('employee_attendance', ['employee_id' => $employee->id, 'attendance_date' => '2026-11-25']);

        $this->from(route('hr.dashboard', $week))->post($url, [...$week, 'present_days' => [7]])
            ->assertSessionHasErrors('present_days.0');
        $this->post($url, $week)->assertRedirect();

        $this->assertDatabaseCount('employee_attendance', 2);
        $this->assertDatabaseHas('employee_attendance', ['employee_id' => $employee->id, 'attendance_date' => '2026-11-30']);
        $this->assertDatabaseHas('employee_attendance', ['employee_id' => $other->id, 'attendance_date' => '2026-11-23']);

        $this->actingAs($this->userWithRole(Role::FINANCE))->post($url, $week)->assertForbidden();
    }

    private function userWithRole(string $key): User
    {
        $role = Role::create(['key' => $key, 'name' => ucfirst($key)]);

        return User::factory()->create(['role_id' => $role->id]);
    }
}
