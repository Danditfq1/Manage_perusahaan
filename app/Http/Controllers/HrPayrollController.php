<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HrPayrollController extends Controller
{
    public function index(): View
    {
        return view('hr.payroll', [
            'employees' => Employee::query()->orderBy('name')->orderBy('id')->paginate(15),
        ]);
    }

    public function calendar(Request $request): RedirectResponse
    {
        $data = $request->validate(['employee' => ['nullable', 'integer', 'exists:employees,id']]);

        return isset($data['employee'])
            ? redirect()->route('hr.payroll.show', ['employee' => $data['employee'], 'month' => $request->query('month')])
            : redirect()->route('hr.payroll.index');
    }

    public function show(Request $request, Employee $employee): View
    {
        $data = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'from' => ['required_with:to', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'to' => ['required_with:from', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
        ]);
        $today = CarbonImmutable::today('Asia/Jakarta');
        $month = isset($data['month'])
            ? CarbonImmutable::createFromFormat('!Y-m', $data['month'], 'Asia/Jakarta')->locale('id')
            : $today->startOfMonth()->locale('id');
        $first = $month->startOfWeek(CarbonInterface::MONDAY);
        $last = $month->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);
        $attendance = $this->attendance($employee)->whereBetween('attendance_date', [
            $month->toDateString(), $month->endOfMonth()->toDateString(),
        ])->get()->keyBy('attendance_date');

        $oldest = $this->attendance($employee)->whereNull('payroll_reference')->min('attendance_date');
        $from = $data['from'] ?? min($oldest ?? $today->toDateString(), $today->toDateString());
        $to = $data['to'] ?? $today->toDateString();
        $review = isset($data['from'], $data['to']) ? $this->review($employee, $from, $to) : null;

        return view('hr.payroll-calendar', [
            'employee' => $employee,
            'month' => $month,
            'first' => $first,
            'last' => $last,
            'today' => $today,
            'attendance' => $attendance,
            'from' => $from,
            'to' => $to,
            'review' => $review,
            'advances' => $this->advances($employee)->orderByDesc('advance_date')->orderByDesc('id')
                ->paginate(10, ['*'], 'kasbon')->withQueryString(),
            'advanceBalance' => $this->advanceBalance($employee),
            'payments' => $this->payments($employee)->orderByDesc('paid_at')->orderByDesc('reference')
                ->paginate(10, ['*'], 'pembayaran')->withQueryString(),
            'download' => $request->session()->get('payroll_download'),
        ]);
    }

    public function attendanceStore(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'work_units' => ['required', 'integer', 'in:0,1,2'],
            'overtime_hours' => ['nullable', 'integer', 'between:0,24'],
            'overtime_minutes' => ['nullable', 'integer', 'between:0,59'],
            'remove' => ['sometimes', 'accepted'],
        ]);
        $units = isset($data['remove']) ? 0 : (int) $data['work_units'];
        $minutes = (int) ($data['overtime_hours'] ?? 0) * 60 + (int) ($data['overtime_minutes'] ?? 0);

        if ($units > 0 && $minutes > 1440) {
            throw ValidationException::withMessages(['overtime_hours' => 'Lembur maksimal 24 jam per tanggal.']);
        }

        DB::transaction(function () use ($employee, $data, $units, $minutes): void {
            Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $row = $this->attendance($employee)->where('attendance_date', $data['date']);

            if ((clone $row)->whereNotNull('payroll_reference')->exists()) {
                throw ValidationException::withMessages(['date' => 'Absensi yang sudah dibayar terkunci.']);
            }

            if ($units === 0) {
                $row->delete();

                return;
            }

            $row->updateOrInsert(
                ['employee_id' => $employee->id, 'attendance_date' => $data['date']],
                ['work_units' => $units, 'overtime_minutes' => $minutes],
            );
        }, 3);

        return redirect()->route('hr.payroll.show', ['employee' => $employee, 'month' => substr($data['date'], 0, 7)])
            ->with('success', $units === 0 ? 'Absensi dihapus.' : 'Absensi disimpan.');
    }

    public function advanceStore(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'advance_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'advance_amount' => ['required', 'string', 'regex:/^(?:[0-9]{1,12}|[0-9]{1,3}(?:\.[0-9]{3}){1,3})$/D'],
            'note' => ['nullable', 'string', 'max:250'],
        ]);
        $amount = (int) str_replace('.', '', $data['advance_amount']);

        if ($amount < 1) {
            throw ValidationException::withMessages(['advance_amount' => 'Nominal kasbon harus lebih dari Rp 0.']);
        }

        DB::transaction(function () use ($request, $employee, $data, $amount): void {
            Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $this->advances($employee)->insert([
                'employee_id' => $employee->id,
                'advance_date' => $data['advance_date'],
                'amount' => $amount,
                'note' => $data['note'] ?? null,
                'recorded_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 3);

        return redirect(route('hr.payroll.show', $employee).'#kasbon')->with('success', 'Kasbon dicatat.');
    }

    public function store(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'review' => ['required', 'string', 'size:64'],
            'advance_deduction' => ['nullable', 'string', 'regex:/^(?:[0-9]{1,15}|[0-9]{1,3}(?:\.[0-9]{3}){1,4})$/D'],
        ]);
        $deduction = (int) str_replace('.', '', $data['advance_deduction'] ?? '0');

        $reference = DB::transaction(function () use ($employee, $request, $data, $deduction): string {
            $current = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $review = $this->review($current, $data['from'], $data['to']);

            if (! hash_equals($review['signature'], $data['review']) || $review['gross'] <= 0) {
                throw ValidationException::withMessages(['payroll' => 'Data gaji berubah atau tidak ada nominal yang bisa dibayar. Tinjau ulang periode ini.']);
            }

            if ($deduction > min($review['gross'], $this->advanceBalance($current))) {
                throw ValidationException::withMessages(['advance_deduction' => 'Potongan melebihi sisa kasbon atau gaji kotor.']);
            }

            $reference = (string) Str::uuid();
            $this->payments($current)->insert([
                'employee_id' => $current->id,
                'reference' => $reference,
                'week_start' => $data['from'],
                'period_end' => $data['to'],
                'days_worked' => 0, // Legacy weekly payments stored whole days here.
                'work_units' => $review['units'],
                'daily_salary' => $current->daily_salary,
                'amount' => $review['gross'] - $deduction,
                'overtime_hundredths' => 0,
                'overtime_minutes' => $review['minutes'],
                'overtime_rate' => $current->overtime_pay,
                'overtime_amount' => $review['overtime'],
                'advance_deduction' => $deduction,
                'paid_by' => $request->user()->id,
                'paid_at' => now(),
            ]);
            $this->attendance($current)->whereIn('attendance_date', $review['rows']->pluck('attendance_date'))
                ->update(['payroll_reference' => $reference]);

            return $reference;
        }, 3);

        return redirect()->route('hr.payroll.show', ['employee' => $employee, 'month' => substr($data['to'], 0, 7)])
            ->with('success', 'Pembayaran gaji dicatat.')
            ->with('payroll_download', $reference);
    }

    public function slip(Employee $employee, string $reference): Response
    {
        $payment = $this->payments($employee)->where('reference', $reference)->first();
        abort_if($payment === null, 404);

        $dates = $payment->period_end === null
            ? collect()
            : $this->attendance($employee)->where('payroll_reference', $reference)->orderBy('attendance_date')->get();
        $pdf = new Dompdf(new Options(['isRemoteEnabled' => false, 'isJavascriptEnabled' => false]));
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('hr.payroll-slip', compact('employee', 'payment', 'dates'))->render());
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"slip-gaji-{$payment->week_start}-{$reference}.pdf\"",
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function review(Employee $employee, string $from, string $to): array
    {
        $rows = $this->attendance($employee)->whereNull('payroll_reference')
            ->whereBetween('attendance_date', [$from, $to])->orderBy('attendance_date')->get();
        $units = (int) $rows->sum('work_units');
        $minutes = (int) $rows->sum('overtime_minutes');
        $halfDays = $employee->half_day_salary === null ? 0 : $rows->where('work_units', 1)->count();
        $base = $this->roundedRate($employee->daily_salary, $units - $halfDays, 2);
        $halfPay = $this->roundedRate($employee->half_day_salary ?? 0, $halfDays, 1);
        $overtime = $this->roundedRate($employee->overtime_pay, $minutes, 60);

        if ($base > PHP_INT_MAX - $halfPay || $base + $halfPay > PHP_INT_MAX - $overtime) {
            throw ValidationException::withMessages(['payroll' => 'Total gaji terlalu besar. Pilih rentang yang lebih pendek.']);
        }

        return [
            'rows' => $rows,
            'units' => $units,
            'minutes' => $minutes,
            'base' => $base + $halfPay,
            'overtime' => $overtime,
            'gross' => $base + $halfPay + $overtime,
            'signature' => hash('sha256', json_encode([
                $employee->id, $from, $to, $employee->daily_salary, $employee->half_day_salary, $employee->overtime_pay, $rows,
            ], JSON_THROW_ON_ERROR)),
        ];
    }

    private function roundedRate(int $rate, int $units, int $divisor): int
    {
        if ($units === 0) {
            return 0;
        }

        $whole = intdiv($rate, $divisor);
        $remainder = intdiv(($rate % $divisor) * $units + intdiv($divisor, 2), $divisor);

        if ($whole > intdiv(PHP_INT_MAX - $remainder, $units)) {
            throw ValidationException::withMessages(['payroll' => 'Total gaji terlalu besar. Pilih rentang yang lebih pendek.']);
        }

        return $whole * $units + $remainder;
    }

    private function advanceBalance(Employee $employee): int
    {
        return (int) $this->advances($employee)->sum('amount')
            - (int) $this->payments($employee)->whereNotNull('period_end')->sum('advance_deduction');
    }

    private function attendance(Employee $employee): Builder
    {
        return DB::table('employee_attendance')->where('employee_id', $employee->id);
    }

    private function payments(Employee $employee): Builder
    {
        return DB::table('employee_payrolls')->where('employee_id', $employee->id);
    }

    private function advances(Employee $employee): Builder
    {
        return DB::table('employee_cash_advances')->where('employee_id', $employee->id);
    }
}
