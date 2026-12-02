<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\AttendanceLog;
use App\Services\Payroll\ConfigurablePayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    public function index()
    {
        $brackets  = DB::table('payroll_tax_brackets')->orderBy('min_salary')->get();
        $employees = Employee::with('department')->where('is_active', true)->get();

        return view('payroll.index', compact('brackets', 'employees'));
    }

    public function generatePayrollRun(Request $request, ConfigurablePayrollService $payrollService)
    {
        $validated = $request->validate([
            'period_month'         => 'required|date_format:Y-m',
            'employee_pension_pct' => 'required|numeric|min:0|max:30',
            'employer_pension_pct' => 'required|numeric|min:0|max:30',
        ]);

        $brackets  = DB::table('payroll_tax_brackets')->orderBy('min_salary')->get()->map(fn($b) => (array)$b)->all();
        $employees = Employee::with('department')->where('is_active', true)->get();
        $payslips  = [];

        foreach ($employees as $emp) {
            $overtimeHours = AttendanceLog::where('employee_id', $emp->id)
                ->whereRaw("DATE_FORMAT(punch_time, '%Y-%m') = ?", [$validated['period_month']])
                ->sum('overtime_hours');

            $hourlyRate  = $emp->base_salary / 192;
            $overtimePay = round($overtimeHours * $hourlyRate * 1.5, 2);

            $calc = $payrollService->calculateNetPay(
                baseSalary: (float)$emp->base_salary,
                taxableAllowances: $overtimePay,
                nonTaxableAllowances: 0.0,
                taxBrackets: $brackets,
                employeePensionPct: (float)$validated['employee_pension_pct'],
                employerPensionPct: (float)$validated['employer_pension_pct']
            );

            $payslips[] = array_merge(['employee' => $emp, 'overtime_hours' => $overtimeHours], $calc);
        }
        \App\Models\ActivityAuditLog::record(
        'PAYROLL_RUN',
        "Monthly Payroll Register Computed ({$validated['period_month']})",
        "Generated payslips for " . count($payslips) . " active staff (Employee Pension: {$validated['employee_pension_pct']}%, Employer Pension: {$validated['employer_pension_pct']}%)."
        );

        return view('payroll.index', [
            'brackets'  => DB::table('payroll_tax_brackets')->orderBy('min_salary')->get(),
            'employees' => $employees,
            'payslips'  => $payslips,
            'period'    => $validated['period_month'],
        ]);
    }
}