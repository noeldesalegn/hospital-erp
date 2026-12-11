<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationsController extends Controller
{
    public function index()
    {
        $departments = Department::orderBy('name')->get();

        $fleetLogs = DB::table('fleet_trip_logs')
            ->latest('trip_date')
            ->limit(15)
            ->get();

        $workOrders = DB::table('maintenance_work_orders as w')
            ->join('departments as d', 'w.department_id', '=', 'd.id')
            ->select('w.*', 'd.name as department_name')
            ->orderByRaw("FIELD(w.status, 'OPEN', 'IN_PROGRESS', 'RESOLVED')")
            ->latest('w.created_at')
            ->limit(20)
            ->get();

        $incidents = DB::table('security_incidents')
            ->latest('occurred_at')
            ->limit(15)
            ->get();

        $stats = [
            'total_km'         => $fleetLogs->sum(fn($t) => max(0, $t->odometer_end - $t->odometer_start)),
            'open_work_orders' => DB::table('maintenance_work_orders')->whereIn('status', ['OPEN', 'IN_PROGRESS'])->count(),
            'active_incidents' => DB::table('security_incidents')->whereIn('status', ['INVESTIGATING', 'CONTAINED'])->count(),
        ];

        return view('operations.index', compact('departments', 'fleetLogs', 'workOrders', 'incidents', 'stats'));
    }

    /**
     * Record Ambulance or Hospital Vehicle Trip Log
     */
    public function storeFleetLog(Request $request)
    {
        $validated = $request->validate([
            'vehicle_plate'          => 'required|string|max:30',
            'vehicle_type'           => 'required|string|max:60',
            'driver_name'            => 'required|string|max:255',
            'destination_or_purpose' => 'required|string|max:255',
            'odometer_start'         => 'required|integer|min:0',
            'odometer_end'           => 'required|integer|gte:odometer_start',
            'fuel_liters'            => 'nullable|numeric|min:0',
            'trip_date'              => 'required|date',
        ]);

        DB::table('fleet_trip_logs')->insert([
            'trip_code'              => 'TRP-' . date('Y') . '-' . rand(1000, 9999),
            'vehicle_plate'          => strtoupper($validated['vehicle_plate']),
            'vehicle_type'           => $validated['vehicle_type'],
            'driver_name'            => $validated['driver_name'],
            'destination_or_purpose' => $validated['destination_or_purpose'],
            'odometer_start'         => $validated['odometer_start'],
            'odometer_end'           => $validated['odometer_end'],
            'fuel_liters'            => $validated['fuel_liters'] ?? 0,
            'trip_date'              => $validated['trip_date'],
            'created_at'             => now(),
            'updated_at'             => now(),
        ]);

        return back()->with('success', 'Ambulance / Fleet trip log recorded.');
    }

    /**
     * Submit STORE_MANAGER or Facility Maintenance Work Order
     */
    public function storeWorkOrder(Request $request)
    {
        $validated = $request->validate([
            'department_id'       => 'required|exists:departments,id',
            'asset_or_location'   => 'required|string|max:255',
            'maintenance_type'    => 'required|in:STORE_MANAGER_REPAIR,PREVENTIVE_PM,ELECTRICAL_PLUMBING,HVAC_OXYGEN_PLANT,IT_NETWORK',
            'priority'            => 'required|in:LOW,MEDIUM,HIGH,CRITICAL_STAT',
            'issue_description'   => 'required|string|max:1000',
            'assigned_technician' => 'nullable|string|max:255',
        ]);

        DB::table('maintenance_work_orders')->insert([
            'wo_number'           => 'WO-' . date('Y') . '-' . rand(1000, 9999),
            'department_id'       => $validated['department_id'],
            'asset_or_location'   => $validated['asset_or_location'],
            'maintenance_type'    => $validated['maintenance_type'],
            'priority'            => $validated['priority'],
            'issue_description'   => $validated['issue_description'],
            'assigned_technician' => $validated['assigned_technician'] ?? 'Unassigned',
            'status'              => 'OPEN',
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        return back()->with('success', 'Maintenance work order dispatched.');
    }

    /**
     * Mark Work Order as Resolved
     */
    public function resolveWorkOrder(int $id)
    {
        DB::table('maintenance_work_orders')
            ->where('id', $id)
            ->update([
                'status'     => 'RESOLVED',
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Work order marked as RESOLVED.');
    }

    /**
     * Log Security, Safety, or Facility Incident
     */
    public function storeIncident(Request $request)
    {
        $validated = $request->validate([
            'location'     => 'required|string|max:255',
            'category'     => 'required|in:SECURITY_BREACH,CLINICAL_EQUIPMENT_FAILURE,POWER_UTILITY_OUTAGE,SANITATION_SPILL,FIRE_SAFETY',
            'severity'     => 'required|in:MINOR,MODERATE,MAJOR,CRITICAL',
            'description'  => 'required|string|max:1000',
            'action_taken' => 'nullable|string|max:500',
            'occurred_at'  => 'required|date',
        ]);

        DB::table('security_incidents')->insert([
            'incident_code' => 'INC-' . date('Y') . '-' . rand(1000, 9999),
            'location'      => $validated['location'],
            'category'      => $validated['category'],
            'severity'      => $validated['severity'],
            'description'   => $validated['description'],
            'action_taken'  => $validated['action_taken'] ?? 'Logged for immediate review',
            'reported_by'   => auth()->user()->name ?? 'Hospital Staff',
            'occurred_at'   => $validated['occurred_at'],
            'status'        => 'INVESTIGATING',
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        return back()->with('success', 'Hospital incident report logged and escalated.');
    }
}