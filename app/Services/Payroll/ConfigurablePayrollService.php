<?php

namespace App\Services\Payroll;

class ConfigurablePayrollService
{
    public function calculateNetPay(
        float $baseSalary,
        float $taxableAllowances,
        float $nonTaxableAllowances,
        array $taxBrackets,
        float $employeePensionPct = 7.0,
        float $employerPensionPct = 11.0
    ): array {
        $grossTaxable = $baseSalary + $taxableAllowances;
        $grossTotal   = $grossTaxable + $nonTaxableAllowances;

        $incomeTax = 0.0;
        foreach ($taxBrackets as $bracket) {
            $min  = (float) $bracket['min_salary'];
            $max  = $bracket['max_salary'] !== null ? (float) $bracket['max_salary'] : null;
            $rate = (float) $bracket['rate_percent'];
            $ded  = (float) $bracket['deduction'];

            if ($grossTaxable >= $min && ($max === null || $grossTaxable <= $max)) {
                $incomeTax = max(0.0, round(($grossTaxable * ($rate / 100)) - $ded, 2));
                break;
            }
        }

        $employeePension = round($baseSalary * ($employeePensionPct / 100), 2);
        $employerPension = round($baseSalary * ($employerPensionPct / 100), 2);
        $netPay          = round($grossTotal - $incomeTax - $employeePension, 2);

        return [
            'base_salary'      => $baseSalary,
            'overtime_and_allowances' => $taxableAllowances,
            'gross_pay'        => $grossTotal,
            'income_tax'       => $incomeTax,
            'employee_pension' => $employeePension,
            'employer_pension' => $employerPension,
            'net_pay'          => $netPay,
        ];
    }
}