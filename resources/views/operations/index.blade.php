@extends('layouts.app')

@section('content')
<div class="mb-6">
    <h2 class="text-xl font-bold text-slate-900">Fleet, Facility Maintenance & Incident Management</h2>
    <p class="text-xs text-slate-500 mt-0.5">Ambulance dispatch logs, STORE_MANAGER & plant maintenance work orders, and hospital security/safety incident reporting</p>
</div>

<!-- KPI Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Logged Fleet Distance</p>
        <p class="text-xl font-bold text-slate-900 font-mono mt-1">{{ number_format($stats['total_km']) }} km</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Open Maintenance Work Orders</p>
        <p class="text-xl font-bold {{ $stats['open_work_orders'] > 0 ? 'text-amber-600' : 'text-emerald-700' }} font-mono mt-1">
            {{ $stats['open_work_orders'] }}
        </p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Active Safety / Security Incidents</p>
        <p class="text-xl font-bold {{ $stats['active_incidents'] > 0 ? 'text-rose-600' : 'text-emerald-700' }} font-mono mt-1">
            {{ $stats['active_incidents'] }}
        </p>
    </div>
</div>

<!-- 3 Action Forms: Ambulance Fleet | Maintenance Work Order | Incident Report -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">

    <!-- 1. Ambulance & Fleet Trip Log -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-1">1. Ambulance & Fleet Trip Log</h3>
        <p class="text-[11px] text-slate-500 mb-3">Track emergency referrals, mileage, and fuel consumption.</p>

        <form action="{{ route('operations.fleet.store') }}" method="POST" class="space-y-2.5 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Plate Number</label>
                    <input type="text" name="vehicle_plate" placeholder="ET-04-39210" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Vehicle Type</label>
                    <select name="vehicle_type" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                        <option value="ICU Ambulance">ICU Ambulance</option>
                        <option value="Standard Ambulance">Standard Ambulance</option>
                        <option value="Supply Pickup Truck">Supply Pickup Truck</option>
                        <option value="Admin Duty Vehicle">Admin Duty Vehicle</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Driver Full Name</label>
                <input type="text" name="driver_name" placeholder="e.g. Ato Dawit Bekele" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Destination / Referral Purpose</label>
                <input type="text" name="destination_or_purpose" placeholder="e.g. Emergency ICU Referral to Regional Hospital" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Odo Start</label>
                    <input type="number" name="odometer_start" placeholder="45200" required class="w-full border border-slate-300 rounded-lg px-2 py-1.5 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Odo End</label>
                    <input type="number" name="odometer_end" placeholder="45245" required class="w-full border border-slate-300 rounded-lg px-2 py-1.5 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Fuel (L)</label>
                    <input type="number" step="0.1" name="fuel_liters" value="0" class="w-full border border-slate-300 rounded-lg px-2 py-1.5 font-mono">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Trip Date</label>
                <input type="date" name="trip_date" value="{{ date('Y-m-d') }}" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg shadow-sm transition">
                Save Fleet Trip Log
            </button>
        </form>
    </div>

    <!-- 2. Maintenance Work Order -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-1">2. Maintenance Work Order</h3>
        <p class="text-[11px] text-slate-500 mb-3">Request STORE_MANAGER equipment repair or facility upkeep.</p>

        <form action="{{ route('operations.workorders.store') }}" method="POST" class="space-y-2.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Requesting Department</label>
                <select name="department_id" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Equipment Tag or Room / Ward</label>
                <input type="text" name="asset_or_location" placeholder="e.g. MED-EQ-0940 (ICU Ventilator) or OR-2" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Category</label>
                    <select name="maintenance_type" class="w-full border border-slate-300 rounded-lg px-2 py-1.5">
                        <option value="STORE_MANAGER_REPAIR">STORE_MANAGER Repair</option>
                        <option value="PREVENTIVE_PM">Preventive PM</option>
                        <option value="HVAC_OXYGEN_PLANT">Oxygen Plant / HVAC</option>
                        <option value="ELECTRICAL_PLUMBING">Electrical / Plumbing</option>
                        <option value="IT_NETWORK">IT / CCTV / Network</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Priority</label>
                    <select name="priority" class="w-full border border-slate-300 rounded-lg px-2 py-1.5">
                        <option value="MEDIUM">Medium</option>
                        <option value="HIGH">High</option>
                        <option value="CRITICAL_STAT">CRITICAL (STAT)</option>
                        <option value="LOW">Low / Routine</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Fault Description</label>
                <input type="text" name="issue_description" placeholder="Describe fault or calibration need..." required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Assigned Engineer / Technician</label>
                <input type="text" name="assigned_technician" placeholder="e.g. Eng. Robel Kassahun" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <button type="submit" class="w-full py-2 bg-teal-700 hover:bg-teal-800 text-white font-semibold rounded-lg shadow-sm transition">
                Dispatch Work Order
            </button>
        </form>
    </div>

    <!-- 3. Security & Safety Incident Report -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-1">3. Security & Safety Incident Report</h3>
        <p class="text-[11px] text-slate-500 mb-3">Log safety hazards, utility outages, or security events.</p>

        <form action="{{ route('operations.incidents.store') }}" method="POST" class="space-y-2.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Location / Wing</label>
                <input type="text" name="location" placeholder="e.g. Emergency Gate B / Generator Room" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Incident Type</label>
                    <select name="category" class="w-full border border-slate-300 rounded-lg px-2 py-1.5">
                        <option value="SECURITY_BREACH">Security / Access</option>
                        <option value="POWER_UTILITY_OUTAGE">Power / Water Outage</option>
                        <option value="CLINICAL_EQUIPMENT_FAILURE">Equipment Failure</option>
                        <option value="SANITATION_SPILL">Biohazard / Sanitation</option>
                        <option value="FIRE_SAFETY">Fire / Safety Hazard</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Severity</label>
                    <select name="severity" class="w-full border border-slate-300 rounded-lg px-2 py-1.5">
                        <option value="MODERATE">Moderate</option>
                        <option value="MAJOR">Major</option>
                        <option value="CRITICAL">Critical</option>
                        <option value="MINOR">Minor</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Incident Summary</label>
                <input type="text" name="description" placeholder="What happened..." required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Immediate Containment Action</label>
                <input type="text" name="action_taken" placeholder="e.g. Switched to backup diesel generator" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Date & Time Occurred</label>
                <input type="datetime-local" name="occurred_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <button type="submit" class="w-full py-2 bg-rose-700 hover:bg-rose-800 text-white font-semibold rounded-lg shadow-sm transition">
                Log Incident Report
            </button>
        </form>
    </div>
</div>

<!-- Active Maintenance Work Orders Table -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm mb-6">
    <h3 class="text-sm font-bold text-slate-900 mb-3">STORE_MANAGER & Facility Maintenance Work Orders</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                    <th class="py-2">WO #</th>
                    <th class="py-2">Asset / Location</th>
                    <th class="py-2">Issue & Technician</th>
                    <th class="py-2">Priority</th>
                    <th class="py-2">Status</th>
                    <th class="py-2 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($workOrders as $wo)
                    <tr>
                        <td class="py-2.5 font-mono font-bold text-slate-900">{{ $wo->wo_number }}</td>
                        <td class="py-2.5">
                            <span class="font-semibold text-slate-900">{{ $wo->asset_or_location }}</span>
                            <span class="block text-[10px] text-slate-400">{{ $wo->department_name }} • {{ $wo->maintenance_type }}</span>
                        </td>
                        <td class="py-2.5">
                            {{ $wo->issue_description }}
                            <span class="block text-[10px] text-slate-400">Assigned: {{ $wo->assigned_technician }}</span>
                        </td>
                        <td class="py-2.5">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold
                                {{ $wo->priority === 'CRITICAL_STAT' ? 'bg-rose-100 text-rose-800' : ($wo->priority === 'HIGH' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                                {{ $wo->priority }}
                            </span>
                        </td>
                        <td class="py-2.5">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                                {{ $wo->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $wo->status }}
                            </span>
                        </td>
                        <td class="py-2.5 text-right">
                            @if($wo->status !== 'RESOLVED')
                                <form action="{{ route('operations.workorders.resolve', $wo->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-2.5 py-1 bg-emerald-700 hover:bg-emerald-800 text-white rounded text-[11px] font-semibold">
                                        Mark Resolved
                                    </button>
                                </form>
                            @else
                                <span class="text-slate-400 text-[11px]">Completed</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-4 text-center text-slate-400">No maintenance work orders logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Bottom Split: Ambulance Fleet Logs & Incident Reports -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Fleet Trip Logs -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Ambulance & Fleet Trip Ledger</h3>
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                    <th class="py-2">Vehicle & Driver</th>
                    <th class="py-2">Destination</th>
                    <th class="py-2 text-right">Distance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($fleetLogs as $trip)
                    <tr>
                        <td class="py-2.5">
                            <span class="font-mono font-bold text-slate-900">{{ $trip->vehicle_plate }}</span>
                            <span class="block text-[10px] text-slate-400">{{ $trip->vehicle_type }} • {{ $trip->driver_name }}</span>
                        </td>
                        <td class="py-2.5">
                            {{ $trip->destination_or_purpose }}
                            <span class="block text-[10px] text-slate-400">{{ $trip->trip_date }}</span>
                        </td>
                        <td class="py-2.5 text-right font-mono font-bold text-teal-700">
                            {{ $trip->odometer_end - $trip->odometer_start }} km
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-4 text-center text-slate-400">No fleet trip logs recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Security & Safety Incidents -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Security & Safety Incident Log</h3>
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                    <th class="py-2">Code / Location</th>
                    <th class="py-2">Incident & Action</th>
                    <th class="py-2 text-right">Severity</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($incidents as $inc)
                    <tr>
                        <td class="py-2.5">
                            <span class="font-mono font-bold text-slate-900">{{ $inc->incident_code }}</span>
                            <span class="block text-[10px] text-slate-400">{{ $inc->location }}</span>
                        </td>
                        <td class="py-2.5">
                            {{ $inc->description }}
                            <span class="block text-[10px] text-slate-400">Action: {{ $inc->action_taken }}</span>
                        </td>
                        <td class="py-2.5 text-right">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold
                                {{ in_array($inc->severity, ['MAJOR', 'CRITICAL']) ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $inc->severity }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-4 text-center text-slate-400">No incidents logged.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection