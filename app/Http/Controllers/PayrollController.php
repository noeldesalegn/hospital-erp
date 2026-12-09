<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\AttendanceLog;
use App\Models\ActivityAuditLog;
use App\Services\Payroll\EthiopianPayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PayrollController extends Controller
{
    public function index()
    {
        $brackets = DB::table('payroll_tax_brackets')->orderBy('min_salary')->get();
        return view('payroll.index', compact('brackets'));
    }

    public function generatePayrollRun(Request $request, EthiopianPayrollService $payrollService)
    {
        $validated = $request->validate([
            'period_month'         => 'required|date_format:Y-m',
            'employee_pension_pct' => 'required|numeric|min:0|max:50',
            'employer_pension_pct' => 'required|numeric|min:0|max:50',
        ]);

        $period          = $validated['period_month'];
        $empPension      = (float) $validated['employee_pension_pct'];
        $employerPension = (float) $validated['employer_pension_pct'];

        $brackets  = DB::table('payroll_tax_brackets')->orderBy('min_salary')->get();
        $employees = Employee::with('department')->where('is_active', true)->get();

        $payslips = [];
        foreach ($employees as $emp) {
            $payslips[] = $payrollService->computeEmployeePayslip(
                $emp,
                $period,
                $empPension,
                $employerPension
            );
        }

        ActivityAuditLog::record(
            'PAYROLL_RUN',
            "Monthly Payroll Register Computed ({$period})",
            "Generated payslips for " . count($payslips) . " active staff (Employee Pension: {$empPension}%, Employer Pension: {$employerPension}%)."
        );

        return view('payroll.index', compact('brackets', 'payslips', 'period', 'empPension', 'employerPension'));
    }

    public function showPayslip(Request $request, Employee $employee, EthiopianPayrollService $payrollService)
    {
        $periodMonth        = $request->input('period_month', now()->format('Y-m'));
        $empPensionPct      = (float) $request->input('employee_pension_pct', 7);
        $employerPensionPct = (float) $request->input('employer_pension_pct', 11);

        $employee->load('department');

        $payslip = $payrollService->computeEmployeePayslip(
            $employee,
            $periodMonth,
            $empPensionPct,
            $employerPensionPct
        );

        $start = Carbon::parse($periodMonth . '-01')->startOfMonth();
        $end   = $start->copy()->endOfMonth();

        $attendanceSummary = [
            'days_logged'    => AttendanceLog::where('employee_id', $employee->id)
                ->whereBetween('punch_time', [$start, $end])
                ->count(),
            'regular_hours'  => AttendanceLog::where('employee_id', $employee->id)
                ->whereBetween('punch_time', [$start, $end])
                ->sum('worked_hours'),
            'overtime_hours' => AttendanceLog::where('employee_id', $employee->id)
                ->whereBetween('punch_time', [$start, $end])
                ->sum('overtime_hours'),
        ];

        return view('payroll.payslip', compact(
            'employee',
            'payslip',
            'periodMonth',
            'empPensionPct',
            'employerPensionPct',
            'attendanceSummary'
        ));
    }
    public function storeBracket(Request $request)
    {
        $validated = $request->validate([
            'min_salary'   => 'required|numeric|min:0',
            'max_salary'   => 'nullable|numeric|gt:min_salary',
            'rate_percent' => 'required|numeric|min:0|max:100',
            'deduction'    => 'required|numeric|min:0',
        ]);

        DB::table('payroll_tax_brackets')->insert([
            'min_salary'   => $validated['min_salary'],
            'max_salary'   => $validated['max_salary'] ?? null,
            'rate_percent' => $validated['rate_percent'],
            'deduction'    => $validated['deduction'],
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        ActivityAuditLog::record(
            'PAYROLL_RUN',
            'Added Income Tax Bracket',
            "Band: {$validated['min_salary']} - " . ($validated['max_salary'] ?? 'Over') . " @ {$validated['rate_percent']}%"
        );

        return back()->with('success', 'New income tax bracket added.');
    }

    public function updateBracket(Request $request, int $id)
    {
        $validated = $request->validate([
            'min_salary'   => 'required|numeric|min:0',
            'max_salary'   => 'nullable|numeric|gt:min_salary',
            'rate_percent' => 'required|numeric|min:0|max:100',
            'deduction'    => 'required|numeric|min:0',
        ]);

        DB::table('payroll_tax_brackets')
            ->where('id', $id)
            ->update([
                'min_salary'   => $validated['min_salary'],
                'max_salary'   => $validated['max_salary'] ?? null,
                'rate_percent' => $validated['rate_percent'],
                'deduction'    => $validated['deduction'],
                'updated_at'   => now(),
            ]);

        ActivityAuditLog::record(
            'PAYROLL_RUN',
            "Updated Income Tax Bracket (#{$id})",
            "Updated band to {$validated['min_salary']} - " . ($validated['max_salary'] ?? 'Over') . " @ {$validated['rate_percent']}%"
        );

        return back()->with('success', 'Income tax bracket updated.');
    }

    public function destroyBracket(int $id)
    {
        DB::table('payroll_tax_brackets')->where('id', $id)->delete();

        ActivityAuditLog::record(
            'PAYROLL_RUN',
            "Deleted Income Tax Bracket (#{$id})",
            'Removed bracket row from active payroll tax schedule.'
        );

        return back()->with('success', 'Tax bracket removed.');
    }

    /**
     * One-click reset to current Ethiopian PAYE brackets (Proclamation No. 1395/2025)
     */
    public function syncOfficialBrackets()
    {
        DB::table('payroll_tax_brackets')->truncate();

        DB::table('payroll_tax_brackets')->insert([
            ['min_salary' => 0.00,     'max_salary' => 2000.00,  'rate_percent' => 0.00,  'deduction' => 0.00,    'created_at' => now(), 'updated_at' => now()],
            ['min_salary' => 2001.00,  'max_salary' => 4000.00,  'rate_percent' => 15.00, 'deduction' => 300.00,  'created_at' => now(), 'updated_at' => now()],
            ['min_salary' => 4001.00,  'max_salary' => 7000.00,  'rate_percent' => 20.00, 'deduction' => 500.00,  'created_at' => now(), 'updated_at' => now()],
            ['min_salary' => 7001.00,  'max_salary' => 10000.00, 'rate_percent' => 25.00, 'deduction' => 850.00,  'created_at' => now(), 'updated_at' => now()],
            ['min_salary' => 10001.00, 'max_salary' => 14000.00, 'rate_percent' => 30.00, 'deduction' => 1350.00, 'created_at' => now(), 'updated_at' => now()],
            ['min_salary' => 14001.00, 'max_salary' => null,     'rate_percent' => 35.00, 'deduction' => 2050.00, 'created_at' => now(), 'updated_at' => now()],
        ]);

        ActivityAuditLog::record(
            'PAYROLL_RUN',
            'Synced Official Ethiopian PAYE Brackets (Proc. 1395/2025)',
            'Updated payroll_tax_brackets to the 6-band schedule (ETB 2,000 exempt threshold).'
        );

        return back()->with('success', 'Tax brackets updated to Proclamation No. 1395/2025 rates.');
    }
}