@extends('layouts.app')

@section('content')
<!-- Header Bar -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6 pb-4 border-b border-slate-200">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Hospital Executive Operations Dashboard</h2>
        <p class="text-xs text-slate-500 mt-0.5">
            Live cross-departmental telemetry • {{ now()->format('l, F j, Y') }} • Signed in as <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->role }})
        </p>
    </div>
    <div class="flex items-center gap-2 text-xs">
        <span class="px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold">
            Biometric Terminals: {{ $attendanceStats['online_devices'] }}/{{ $attendanceStats['total_devices'] }} Online
        </span>
    </div>
</div>

<!-- Row 1: Primary Hospital KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    <!-- 1. Active Staff & Dossiers -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Active Hospital Staff</p>
        <p class="text-2xl font-bold text-slate-900 font-mono mt-1">{{ $hrStats['active_staff'] }}</p>
        <p class="text-[11px] mt-1.5">
            <span class="text-emerald-700 font-semibold">{{ $hrStats['complete_dossiers'] }} Complete</span> • 
            <span class="text-amber-600 font-semibold">{{ $hrStats['partial_dossiers'] + $hrStats['missing_critical'] }} Pending Docs</span>
        </p>
    </div>

    <!-- 2. Today's Attendance -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Checked In Today</p>
        <p class="text-2xl font-bold text-teal-700 font-mono mt-1">
            {{ $attendanceStats['present_today'] }} <span class="text-xs font-normal text-slate-400">/ {{ $hrStats['active_staff'] }}</span>
        </p>
        <p class="text-[11px] text-slate-500 mt-1.5">
            Includes <span class="font-semibold text-amber-700">{{ $attendanceStats['manual_today'] }}</span> HR manual entries
        </p>
    </div>

    <!-- 3. Budget Utilization -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Budget Remaining</p>
        @php $remBudget = $financeStats['total_budget'] - $financeStats['total_spent']; @endphp
        <p class="text-xl font-bold text-slate-900 font-mono mt-1">{{ number_format($remBudget, 0) }}</p>
        <p class="text-[11px] text-slate-500 mt-1.5">
            Pending POs: <span class="font-bold text-amber-600">{{ $financeStats['pending_approvals'] }}</span>
        </p>
    </div>

    <!-- 4. Low-Stock Store Alerts -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Store Reorder Alerts</p>
        <p class="text-2xl font-bold {{ $operationsStats['low_stock_items'] > 0 ? 'text-rose-600' : 'text-emerald-700' }} font-mono mt-1">
            {{ $operationsStats['low_stock_items'] }}
        </p>
        <p class="text-[11px] text-slate-500 mt-1.5">
            Assets Value: <span class="font-mono font-semibold">{{ number_format($operationsStats['asset_valuation'], 0) }}</span>
        </p>
    </div>

    <!-- 5. Maintenance & Incidents -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Open Maintenance WOs</p>
        <p class="text-2xl font-bold {{ $operationsStats['open_work_orders'] > 0 ? 'text-amber-600' : 'text-emerald-700' }} font-mono mt-1">
            {{ $operationsStats['open_work_orders'] }}
        </p>
        <p class="text-[11px] text-slate-500 mt-1.5">
            Active Incidents: <span class="font-bold {{ $operationsStats['active_incidents'] > 0 ? 'text-rose-600' : 'text-slate-700' }}">{{ $operationsStats['active_incidents'] }}</span>
        </p>
    </div>
</div>

<!-- Row 2: Departmental Budget Bars & Live Attendance Feed -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Departmental Budget Progress -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold text-slate-900">Departmental Budget Utilization</h3>
            @if(auth()->user()->hasRole('FINANCE'))
                <a href="{{ route('finance.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Open Finance &rarr;</a>
            @endif
        </div>

        <div class="space-y-3.5 text-xs">
            @foreach($departments as $dept)
                @php
                    $pct = $dept->annual_budget > 0 ? min(100, round(($dept->spent_budget / $dept->annual_budget) * 100, 1)) : 0;
                @endphp
                <div>
                    <div class="flex justify-between font-medium mb-1">
                        <span class="text-slate-800">{{ $dept->name }}</span>
                        <span class="font-mono text-slate-500">{{ number_format($dept->spent_budget, 0) }} / {{ number_format($dept->annual_budget, 0) }} ({{ $pct }}%)</span>
                    </div>
                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full rounded-full {{ $pct > 85 ? 'bg-rose-500' : ($pct > 60 ? 'bg-amber-500' : 'bg-teal-600') }}" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Live Attendance Stream -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold text-slate-900">Latest Attendance & Biometric Punches</h3>
            @if(auth()->user()->hasRole('HR'))
                <a href="{{ route('attendance.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Attendance Console &rarr;</a>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                        <th class="py-2">Staff Member</th>
                        <th class="py-2">Time</th>
                        <th class="py-2 text-right">Source</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentPunches as $punch)
                        <tr>
                            <td class="py-2.5 font-semibold text-slate-900">{{ $punch->employee->full_name ?? 'Unknown' }}</td>
                            <td class="py-2.5 font-mono text-slate-500">{{ $punch->punch_time->format('Y-m-d H:i') }}</td>
                            <td class="py-2.5 text-right">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold
                                    {{ $punch->source === 'HR_MANUAL_ENTRY' ? 'bg-amber-100 text-amber-800' : 'bg-teal-100 text-teal-800' }}">
                                    {{ $punch->source }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-center text-slate-400">No attendance logs recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Row 3: Open Maintenance Work Orders & Low-Stock Store Items -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Urgent Maintenance Work Orders -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-slate-900">Active Maintenance & STORE_MANAGER Work Orders</h3>
            <a href="{{ route('operations.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Operations &rarr;</a>
        </div>
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                    <th class="py-2">WO #</th>
                    <th class="py-2">Equipment / Location</th>
                    <th class="py-2 text-right">Priority</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($urgentWorkOrders as $wo)
                    <tr>
                        <td class="py-2.5 font-mono font-bold text-slate-900">{{ $wo->wo_number }}</td>
                        <td class="py-2.5">
                            <span class="font-semibold text-slate-800">{{ $wo->asset_or_location }}</span>
                            <span class="block text-[10px] text-slate-400">{{ $wo->department_name }}</span>
                        </td>
                        <td class="py-2.5 text-right">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold
                                {{ $wo->priority === 'CRITICAL_STAT' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $wo->priority }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-4 text-center text-slate-400">All maintenance work orders are resolved.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Low-Stock Store Items -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-slate-900">Store Items Requiring Restock</h3>
            <a href="{{ route('inventory.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Central Store &rarr;</a>
        </div>
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                    <th class="py-2">SKU / Item</th>
                    <th class="py-2">Current Stock</th>
                    <th class="py-2 text-right">Reorder Min</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($lowStockList as $item)
                    <tr>
                        <td class="py-2.5 font-semibold text-slate-900">{{ $item->name }} <span class="text-[10px] font-mono text-slate-400">({{ $item->sku }})</span></td>
                        <td class="py-2.5 font-mono font-bold text-rose-600">{{ $item->stock_qty }} {{ $item->unit }}</td>
                        <td class="py-2.5 text-right font-mono text-slate-500">{{ $item->reorder_level }} {{ $item->unit }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-4 text-center text-slate-400">All store stock levels are healthy.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection