@extends('layouts.app')

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Hospital Attendance & Biometrics</h2>
        <p class="text-xs text-slate-500 mt-0.5">ZKTeco LAN Socket Polling, ADMS Webhook, USB .dat Fallback, and Audited HR Manual Logs</p>
    </div>
</div>
<div class="flex flex-wrap items-center gap-2 no-print">
    <form action="{{ route('reports.attendance.csv') }}" method="GET" class="inline-flex items-center gap-1.5">
        <input type="month" name="month" value="{{ now()->format('Y-m') }}" class="border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs">
        <button type="submit" class="px-3.5 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-lg shadow-sm">
            ⬇ Download Attendance CSV
        </button>
    </form>
    <button type="button" onclick="window.print()" class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm">
        🖨️ Print Sheet
    </button>
</div>
<!-- Row 1: Hardware Terminals & USB Fallback -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    @forelse($devices as $dev)
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="flex items-center gap-1.5 mb-1">
                    <span class="w-2 h-2 rounded-full {{ $dev->is_online ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                    <span class="text-[11px] font-bold text-slate-600">{{ $dev->brand }} ({{ $dev->protocol }})</span>
                </div>
                <h4 class="text-sm font-bold text-slate-900">{{ $dev->name }}</h4>
                <p class="text-[11px] text-slate-400 font-mono">{{ $dev->ip_address }}:{{ $dev->port }}</p>
                <p class="text-[10px] text-slate-400 mt-0.5">Synced: {{ optional($dev->last_synced_at)->diffForHumans() ?? 'Never' }}</p>
            </div>
            <form action="{{ route('attendance.devices.poll', $dev) }}" method="POST">
                @csrf
                <button type="submit" class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                    Poll LAN
                </button>
            </form>
        </div>
    @empty
        <div class="bg-white p-4 rounded-xl border border-slate-200 text-xs text-slate-400">
            No biometric machines configured.
        </div>
    @endforelse

    <!-- USB .dat File Upload Fallback -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h4 class="text-sm font-bold text-slate-900 mb-1">USB .dat Flash Drive Importer</h4>
        <p class="text-[11px] text-slate-400 mb-2">Import standard ZKTeco offline punch logs directly.</p>
        <form action="{{ route('attendance.import.dat') }}" method="POST" enctype="multipart/form-data" class="flex gap-2">
            @csrf
            <input type="file" name="dat_file" required class="flex-1 text-xs border border-slate-300 rounded-lg p-1 outline-none">
            <button type="submit" class="px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                Import
            </button>
        </form>
    </div>
</div>

<!-- Row 2: Single Manual Entry Form & Bulk Shift Attendance Sheet -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Single Staff Manual Punch Form -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-1">Single Staff HR Manual Entry</h3>
        <p class="text-[11px] text-slate-500 mb-4">Explicit audit logging with mandatory reason classification.</p>

        <form action="{{ route('attendance.manual.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Employee</label>
                <select name="employee_id" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->emp_code }} — {{ $emp->full_name }} ({{ $emp->shift_mode }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Date</label>
                    <input type="date" name="attendance_date" value="{{ date('Y-m-d') }}" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Shift Type</label>
                    <select name="shift_type" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                        <option value="REGULAR_8H">Day Shift (8h)</option>
                        <option value="ROTATING_SHIFT">Rotating Ward Shift</option>
                        <option value="NIGHT_DUTY">Night Duty Shift</option>
                        <option value="DUTY_24H">24H Call Shift</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Check In</label>
                    <input type="time" name="check_in_time" value="08:00" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Check Out</label>
                    <input type="time" name="check_out_time" value="17:00" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Overtime (Hrs)</label>
                    <input type="number" step="0.5" name="overtime_hours" value="0" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Reason Code</label>
                <select name="manual_reason" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                    <option value="FORGOT_PUNCH">Forgot Punch (Supervisor Sighted)</option>
                    <option value="BIOMETRIC_SENSOR_ISSUE">Surgical Scrub / Sensor Worn</option>
                    <option value="FIELD_DUTY_AMBULANCE">External Ambulance / Patient Transfer</option>
                    <option value="POWER_NETWORK_OUTAGE">Power or LAN Outage</option>
                    <option value="HR_APPROVED_ADJUSTMENT">HR Official Roster Adjustment</option>
                </select>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Audit Remarks</label>
                <input type="text" name="manual_remarks" placeholder="Provide context for audit inspection..." required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
            </div>

            <button type="submit" class="w-full py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-semibold rounded-lg shadow-sm transition">
                Record Audited Manual Attendance
            </button>
        </form>
    </div>

    <!-- Bulk Shift Attendance Sheet -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-1">Bulk Shift Attendance Sheet</h3>
        <p class="text-[11px] text-slate-500 mb-4">Post attendance for an entire ward shift in one submission.</p>

        <form action="{{ route('attendance.bulk.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <input type="date" name="attendance_date" value="{{ date('Y-m-d') }}" required class="border border-slate-300 rounded-lg px-2.5 py-1.5">
                <select name="manual_reason" class="border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="HR_APPROVED_ADJUSTMENT">Ward Roster Logbook</option>
                    <option value="POWER_NETWORK_OUTAGE">Local Terminal Down</option>
                </select>
            </div>
            <input type="text" name="manual_remarks" placeholder="Audit memo (e.g. Verified against ICU shift paper roster)" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">

            <div class="max-h-64 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 sticky top-0">
                        <tr>
                            <th class="p-2">Include</th>
                            <th class="p-2">Staff</th>
                            <th class="p-2">In</th>
                            <th class="p-2">Out</th>
                            <th class="p-2">OT</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($employees->take(10) as $idx => $emp)
                            <tr>
                                <td class="p-2 text-center">
                                    <input type="checkbox" name="rows[{{ $idx }}][selected]" value="1" checked class="rounded text-teal-600">
                                    <input type="hidden" name="rows[{{ $idx }}][employee_id]" value="{{ $emp->id }}">
                                </td>
                                <td class="p-2 font-medium">{{ $emp->full_name }}</td>
                                <td class="p-2"><input type="time" name="rows[{{ $idx }}][check_in_time]" value="08:00" class="border rounded px-1 py-0.5"></td>
                                <td class="p-2"><input type="time" name="rows[{{ $idx }}][check_out_time]" value="17:00" class="border rounded px-1 py-0.5"></td>
                                <td class="p-2"><input type="number" step="0.5" name="rows[{{ $idx }}][overtime_hours]" value="0" class="w-12 border rounded px-1 py-0.5"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <button type="submit" class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg shadow-sm transition">
                Submit Selected Bulk Shift Logs
            </button>
        </form>
    </div>
</div>

<!-- Row 3: Attendance Audit Log -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-sm font-bold text-slate-900">Attendance Audit Ledger</h3>
        <span class="text-xs text-slate-400">Total Punches: {{ $logs->total() }}</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                    <th class="py-2">Employee</th>
                    <th class="py-2">Punch Time</th>
                    <th class="py-2">Check Out</th>
                    <th class="py-2">Hours / OT</th>
                    <th class="py-2">Capture Channel</th>
                    <th class="py-2">Audit Trace</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr>
                        <td class="py-3 font-semibold text-slate-900">
                            {{ $log->employee->full_name ?? 'Unknown' }}
                            <span class="block text-[10px] text-slate-400 font-mono">{{ $log->employee->emp_code ?? '' }}</span>
                        </td>
                        <td class="py-3 font-mono">{{ $log->punch_time->format('Y-m-d H:i') }}</td>
                        <td class="py-3 font-mono">{{ optional($log->check_out_time)->format('H:i') ?? '—' }}</td>
                        <td class="py-3">{{ $log->worked_hours }}h (OT: {{ $log->overtime_hours }}h)</td>
                        <td class="py-3">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold
                                {{ $log->source === 'HR_MANUAL_ENTRY' ? 'bg-amber-100 text-amber-800' : 'bg-teal-100 text-teal-800' }}">
                                {{ $log->source }}
                            </span>
                        </td>
                        <td class="py-3 text-slate-500">
                            {{ $log->manual_reason ? "[$log->manual_reason] " : '' }}{{ $log->manual_remarks ?? 'Biometric Device Verified' }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center text-slate-400">No attendance records logged.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $logs->links() }}
    </div>
</div>
@endsection