<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Department;
use App\Models\AttendanceLog;
use App\Models\BiometricDevice;
use App\Models\FixedAsset;
use App\Models\ActivityAuditLog;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        // 1. HR & Employee Dossier KPIs
        $hrStats = [
            'active_staff'      => Employee::where('is_active', true)->count(),
            'complete_dossiers' => Employee::where('dossier_status', 'COMPLETE')->count(),
            'partial_dossiers'  => Employee::where('dossier_status', 'PARTIAL_GRACE_PERIOD')->count(),
            'missing_critical'  => Employee::where('dossier_status', 'MISSING_CRITICAL')->count(),
        ];

        // 2. Today's Attendance & Biometric Hardware Status
        $attendanceStats = [
            'present_today'   => AttendanceLog::whereDate('punch_time', $today)->distinct('employee_id')->count('employee_id'),
            'manual_today'    => AttendanceLog::whereDate('punch_time', $today)->where('source', 'HR_MANUAL_ENTRY')->count(),
            'online_devices'  => BiometricDevice::where('is_online', true)->count(),
            'total_devices'   => BiometricDevice::count(),
        ];

        // 3. Finance, Budget & Procurement KPIs
        $departments = Department::all();
        $financeStats = [
            'total_budget'       => $departments->sum('annual_budget'),
            'total_spent'        => $departments->sum('spent_budget'),
            'cashier_today'      => DB::table('cashier_receipts')->whereDate('receipt_date', $today)->sum('amount'),
            'pending_approvals'  => DB::table('purchase_requisitions')->where('status', 'PENDING')->count(),
            'outstanding_credit' => DB::table('medical_credit_claims')
                ->whereIn('status', ['SUBMITTED', 'PARTIALLY_PAID'])
                ->selectRaw('SUM(claimed_amount - settled_amount) as bal')
                ->value('bal') ?? 0,
        ];

        // 4. Store, Fixed Assets & Maintenance KPIs
        $operationsStats = [
            'low_stock_items'  => DB::table('inventory_items')->whereColumn('stock_qty', '<=', 'reorder_level')->count(),
            'total_assets'     => FixedAsset::count(),
            'asset_valuation'  => FixedAsset::sum('purchase_cost'),
            'open_work_orders' => DB::table('maintenance_work_orders')->whereIn('status', ['OPEN', 'IN_PROGRESS'])->count(),
            'active_incidents' => DB::table('security_incidents')->whereIn('status', ['INVESTIGATING', 'CONTAINED'])->count(),
        ];

        // 5. Recent Cross-Module Feeds
        $recentPunches = AttendanceLog::with('employee')
            ->latest('punch_time')
            ->limit(6)
            ->get();

        $urgentWorkOrders = DB::table('maintenance_work_orders as w')
            ->join('departments as d', 'w.department_id', '=', 'd.id')
            ->select('w.*', 'd.name as department_name')
            ->whereIn('w.status', ['OPEN', 'IN_PROGRESS'])
            ->orderByRaw("FIELD(w.priority, 'CRITICAL_STAT', 'HIGH', 'MEDIUM', 'LOW')")
            ->limit(5)
            ->get();

        $lowStockList = DB::table('inventory_items')
            ->whereColumn('stock_qty', '<=', 'reorder_level')
            ->limit(5)
            ->get();

        $recentAudits = ActivityAuditLog::latest()->limit(5)->get();

        return view('dashboard', compact(
            'hrStats',
            'attendanceStats',
            'financeStats',
            'operationsStats',
            'departments',
            'recentPunches',
            'urgentWorkOrders',
            'lowStockList',
            'recentAudits'
        ));
    }
}