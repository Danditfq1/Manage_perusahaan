<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HrEmployeeController extends Controller
{
    public function dashboard(Request $request): View
    {
        $data = $request->validate(['week' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:0001-01-01']]);
        $week = $this->weekStart($data['week'] ?? null);
        $days = array_map(fn (int $offset): CarbonImmutable => $week->addDays($offset)->locale('id'), range(0, 6));
        $employees = Employee::query()->orderBy('name')->orderBy('id')->paginate(15)
            ->appends(['week' => $week->toDateString()]);
        $attendance = DB::table('employee_attendance')
            ->whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('attendance_date', [$week->toDateString(), $week->addDays(6)->toDateString()])
            ->get(['employee_id', 'attendance_date', 'work_units', 'payroll_reference'])
            ->groupBy('employee_id')
            ->map(fn ($records) => $records->keyBy('attendance_date'));

        $summary = Employee::query()
            ->selectRaw('COUNT(*) AS employee_count, COALESCE(SUM(daily_salary), 0) AS daily_total')
            ->firstOrFail();

        return view('hr.dashboard', [
            'employeeCount' => (int) $summary->employee_count,
            'dailyTotal' => (int) $summary->daily_total,
            'paidWeeklyTotal' => (int) DB::table('employee_payrolls')->where('paid_at', '>=', $week->startOfDay())
                ->where('paid_at', '<', $week->addWeek()->startOfDay())->sum('amount'),
            'week' => $week,
            'days' => $days,
            'employees' => $employees,
            'attendance' => $attendance,
        ]);
    }

    public function saveAttendance(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'week' => ['required', 'date_format:Y-m-d', 'after_or_equal:0001-01-01'],
            'attendance' => ['sometimes', 'array:0,1,2,3,4,5,6'],
            'attendance.*' => ['required', 'integer', 'in:0,1,2'],
            'present_days' => ['sometimes', 'array', 'max:7'],
            'present_days.*' => ['required', 'integer', 'between:0,6', 'distinct'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $week = $this->weekStart($data['week']);
        $entries = $data['attendance'] ?? array_replace(array_fill(0, 7, 0), array_fill_keys($data['present_days'] ?? [], 2));

        DB::transaction(function () use ($employee, $week, $entries): void {
            Employee::query()->lockForUpdate()->findOrFail($employee->id);
            foreach ($entries as $offset => $units) {
                $date = $week->addDays((int) $offset)->toDateString();
                if ($date > now('Asia/Jakarta')->toDateString()) {
                    continue;
                }

                $key = ['employee_id' => $employee->id, 'attendance_date' => $date];
                $row = DB::table('employee_attendance')->where($key);
                if ((clone $row)->whereNotNull('payroll_reference')->exists()) {
                    continue;
                }

                if ((int) $units === 0) {
                    $row->delete();
                } else {
                    $row->updateOrInsert($key, ['work_units' => $units]);
                }
            }
        }, 3);

        return redirect()->route('hr.dashboard', ['week' => $week->toDateString(), 'page' => $data['page'] ?? 1])
            ->with('success', 'Absensi mingguan berhasil disimpan.');
    }

    private function weekStart(?string $date): CarbonImmutable
    {
        $day = $date === null
            ? CarbonImmutable::today('Asia/Jakarta')
            : CarbonImmutable::parse($date, 'Asia/Jakarta');

        return $day->startOfWeek(CarbonInterface::MONDAY);
    }

    public function index(Request $request): View
    {
        $editId = $request->integer('ubah');

        $editing = $editId > 0 ? Employee::query()->findOrFail($editId) : null;

        if ($request->boolean('popup') && ($editing || $request->boolean('tambah'))) {
            $page = max(1, $request->integer('page', 1));

            return view('hr._employee-dialog', [
                'editing' => $editing,
                'page' => $page,
                'listUrl' => route('hr.employees.index', ['page' => $page]),
            ]);
        }

        return view('hr.employees', [
            'editing' => $editing,
            'adding' => $request->boolean('tambah'),
            'employees' => Employee::query()->orderBy('name')->orderBy('id')->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Employee::create($this->employeeData($request));

        return redirect()->route('hr.employees.index')->with('success', 'Data karyawan berhasil ditambahkan.');
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $employee->update($this->employeeData($request));

        return redirect()->route('hr.employees.index', ['page' => max(1, $request->integer('page', 1))])
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    private function employeeData(Request $request): array
    {
        foreach (['daily_salary', 'half_day_salary', 'overtime_pay'] as $field) {
            $value = $request->input($field);
            if (is_string($value) && preg_match('/\A(?:[0-9]+|[0-9]{1,3}(?:\.[0-9]{3})+)\z/', $value)) {
                $digits = ltrim(str_replace('.', '', $value), '0');
                $request->merge([$field => $digits === '' ? '0' : $digits]);
            }
        }

        $employee = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:1000'],
            'joined_month' => ['required', 'string', 'regex:/^(?!0000)[0-9]{4}-(0[1-9]|1[0-2])$/D'],
            'position' => ['required', 'string', 'max:120'],
            'daily_salary' => ['required', 'integer', 'min:0', 'max:9000000000000000'],
            'half_day_salary' => ['nullable', 'integer', 'min:0', 'max:9000000000000000'],
            'overtime_pay' => ['required', 'integer', 'min:0', 'max:9000000000000000'],
        ], [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'integer' => ':attribute harus berupa rupiah bulat.',
            'min.numeric' => ':attribute minimal Rp 0.',
            'joined_month.regex' => 'Pilih bulan dan tahun bergabung yang valid.',
        ], [
            'name' => 'Nama karyawan',
            'address' => 'Alamat',
            'joined_month' => 'Bulan bergabung',
            'position' => 'Posisi',
            'daily_salary' => 'Gaji harian',
            'half_day_salary' => 'Gaji setengah hari',
            'overtime_pay' => 'Gaji lembur',
        ]);

        $employee['joined_month'] .= '-01';
        $employee['half_day_salary'] ??= null;

        return $employee;
    }
}
