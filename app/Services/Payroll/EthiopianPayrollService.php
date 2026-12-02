<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\AttendanceLog;
use Illuminate\Support\Facades\DB;

class EthiopianPayrollService
{
    /**
     * Compute gross-to-net salary, overtime pay, progressive income tax,
     * and employee/employer pension contributions for a given YYYY-MM period.
     */
    public function computeEmployeePayslip(
        Employee $employee,
        string $periodMonth,
        float $empPensionPct = 7.0,
        float $employerPensionPct = 11.0
    ): array {
        $baseSalary = (float) $employee->base_salary;

        // Sum approved/logged overtime hours for the selected YYYY-MM period
        $overtimeHours = (float) AttendanceLog::where('employee_id', $employee->id)
            ->whereRaw("DATE_FORMAT(punch_time, '%Y-%m') = ?", [$periodMonth])
            ->sum('overtime_hours');

        // Standard Ethiopian monthly divisor: 208 hours (26 days * 8h) at 1.5x OT multiplier
        $hourlyRate  = $baseSalary / 208;
        $overtimePay = round($overtimeHours * $hourlyRate * 1.5, 2);

        $grossPay = round($baseSalary + $overtimePay, 2);

        // Dynamic progressive tax bracket lookup from `payroll_tax_brackets`
        $bracket = DB::table('payroll_tax_brackets')
            ->where('min_salary', '<=', $grossPay)
            ->where(function ($q) use ($grossPay) {
                $q->where('max_salary', '>=', $grossPay)
                  ->orWhereNull('max_salary');
            })
            ->orderByDesc('min_salary')
            ->first();

        $incomeTax = 0.0;
        if ($bracket && $bracket->rate_percent > 0) {
            $incomeTax = round(($grossPay * ($bracket->rate_percent / 100)) - $bracket->deduction, 2);
            $incomeTax = max(0, $incomeTax);
        }

        // Statutory pension applies to base salary
        $employeePension = round($baseSalary * ($empPensionPct / 100), 2);
        $employerPension = round($baseSalary * ($employerPensionPct / 100), 2);

        $netPay = round($grossPay - $incomeTax - $employeePension, 2);

        return [
            'employee'         => $employee,
            'employee_id'      => $employee->id,
            'base_salary'      => $baseSalary,
            'overtime_hours'   => round($overtimeHours, 2),
            'overtime_pay'     => $overtimePay,
            'gross_pay'        => $grossPay,
            'income_tax'       => $incomeTax,
            'employee_pension' => $employeePension,
            'employer_pension' => $employerPension,
            'net_pay'          => $netPay,
        ];
    }
}