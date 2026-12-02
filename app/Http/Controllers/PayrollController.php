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
}