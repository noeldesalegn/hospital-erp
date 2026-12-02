<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Services\Payroll\EthiopianPayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportExportController extends Controller
{
    /**
     * 1. Export Monthly Attendance Sheet (CSV)
     */
    public function exportAttendanceCsv(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        $start = Carbon::parse($month . '-01')->startOfMonth();
        $end   = $start->copy()->endOfMonth();

        $logs = AttendanceLog::with(['employee.department', 'device'])
            ->whereBetween('punch_time', [$start, $end])
            ->orderBy('punch_time')
            ->get();

        $filename = "Hospital_Attendance_Sheet_{$month}.csv";

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Employee Code',
                'Full Name',
                'Department',
                'Date',
                'Check-In',
                'Check-Out',
                'Shift Type',
                'Worked Hours',
                'Overtime Hours',
                'Source',
                'Manual Override Reason',
                'Remarks',
            ]);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->employee->emp_code ?? 'N/A',
                    $log->employee->full_name ?? 'Unknown',
                    $log->employee->department->name ?? 'Unassigned',
                    $log->punch_time->format('Y-m-d'),
                    $log->punch_time->format('H:i:s'),
                    $log->check_out_time ? Carbon::parse($log->check_out_time)->format('H:i:s') : 'Open',
                    $log->shift_type,
                    number_format($log->worked_hours, 2),
                    number_format($log->overtime_hours, 2),
                    $log->source,
                    $log->manual_reason ?? '-',
                    $log->manual_remarks ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * 2. Export Monthly Payroll Register (CSV)
     */
    public function exportPayrollCsv(Request $request, EthiopianPayrollService $payrollService)
    {
        $periodMonth       = $request->input('period_month', now()->format('Y-m'));
        $empPensionPct     = (float) $request->input('employee_pension_pct', 7);
        $employerPensionPct= (float) $request->input('employer_pension_pct', 11);

        $employees = Employee::with('department')->where('is_active', true)->get();
        $filename  = "Hospital_Payroll_Register_{$periodMonth}.csv";

        return response()->streamDownload(function () use ($employees, $payrollService, $periodMonth, $empPensionPct, $employerPensionPct) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Emp Code',
                'Employee Name',
                'Department',
                'Base Salary',
                'Overtime Pay',
                'Gross Earnings',
                'Income Tax',
                "Employee Pension ({$empPensionPct}%)",
                "Employer Pension ({$employerPensionPct}%)",
                'Net Pay',
            ]);

            foreach ($employees as $emp) {
                $slip = $payrollService->computeEmployeePayslip(
                    $emp,
                    $periodMonth,
                    $empPensionPct,
                    $employerPensionPct
                );

                fputcsv($handle, [
                    $emp->emp_code,
                    $emp->full_name,
                    $emp->department->name ?? 'Unassigned',
                    number_format($slip['base_salary'], 2, '.', ''),
                    number_format($slip['overtime_pay'], 2, '.', ''),
                    number_format($slip['gross_pay'], 2, '.', ''),
                    number_format($slip['income_tax'], 2, '.', ''),
                    number_format($slip['employee_pension'], 2, '.', ''),
                    number_format($slip['employer_pension'], 2, '.', ''),
                    number_format($slip['net_pay'], 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * 3. Export Store Inventory Balances & Valuation (CSV)
     */
    public function exportInventoryCsv()
    {
        $items    = DB::table('inventory_items')->orderBy('category')->orderBy('name')->get();
        $filename = 'Hospital_Store_Inventory_Balances_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($items) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'SKU',
                'Item Description',
                'Category',
                'Unit',
                'Stock On Hand',
                'Minimum Reorder Level',
                'Stock Status',
                'Unit Cost',
                'Total Line Valuation',
            ]);

            foreach ($items as $item) {
                $isLow = $item->stock_qty <= $item->reorder_level;
                fputcsv($handle, [
                    $item->sku,
                    $item->name,
                    $item->category,
                    $item->unit,
                    $item->stock_qty,
                    $item->reorder_level,
                    $isLow ? 'LOW STOCK - REORDER' : 'IN STOCK',
                    number_format($item->unit_cost, 2, '.', ''),
                    number_format($item->stock_qty * $item->unit_cost, 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}