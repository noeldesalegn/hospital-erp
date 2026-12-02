@extends('layouts.app')

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-slate-900">System Activity & Compliance Audit Trail</h2>
        <p class="text-xs text-slate-500 mt-0.5">Immutable administrative log of HR manual attendance overrides, payroll runs, and role/security changes</p>
    </div>
    <button onclick="window.print()" class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm">
        Print Audit Report
    </button>
</div>

<!-- Category Filter Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <a href="{{ route('admin.audit.index') }}" class="bg-white p-4 rounded-xl border {{ !request('category') ? 'border-teal-600 ring-1 ring-teal-600' : 'border-slate-200' }} shadow-sm hover:bg-slate-50 transition">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">All Logged Events</p>
        <p class="text-xl font-bold text-slate-900 font-mono mt-1">{{ $counts['all'] }}</p>
    </a>

    <a href="{{ route('admin.audit.index', ['category' => 'ATTENDANCE_OVERRIDE']) }}" class="bg-white p-4 rounded-xl border {{ request('category') === 'ATTENDANCE_OVERRIDE' ? 'border-amber-500 ring-1 ring-amber-500' : 'border-slate-200' }} shadow-sm hover:bg-slate-50 transition">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Manual Attendance Overrides</p>
        <p class="text-xl font-bold text-amber-600 font-mono mt-1">{{ $counts['attendance'] }}</p>
    </a>

    <a href="{{ route('admin.audit.index', ['category' => 'PAYROLL_RUN']) }}" class="bg-white p-4 rounded-xl border {{ request('category') === 'PAYROLL_RUN' ? 'border-emerald-600 ring-1 ring-emerald-600' : 'border-slate-200' }} shadow-sm hover:bg-slate-50 transition">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Payroll Run Executions</p>
        <p class="text-xl font-bold text-emerald-700 font-mono mt-1">{{ $counts['payroll'] }}</p>
    </a>

    <a href="{{ route('admin.audit.index', ['category' => 'ROLE_SECURITY_CHANGE']) }}" class="bg-white p-4 rounded-xl border {{ request('category') === 'ROLE_SECURITY_CHANGE' ? 'border-rose-600 ring-1 ring-rose-600' : 'border-slate-200' }} shadow-sm hover:bg-slate-50 transition">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Role & Password Changes</p>
        <p class="text-xl font-bold text-rose-600 font-mono mt-1">{{ $counts['security'] }}</p>
    </a>
</div>

<!-- Search & Filter Bar -->
<div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm mb-6">
    <form action="{{ route('admin.audit.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3 text-xs">
        <select name="category" class="border border-slate-300 rounded-lg px-3 py-2">
            <option value="">All Event Categories</option>
            <option value="ATTENDANCE_OVERRIDE" @selected(request('category') === 'ATTENDANCE_OVERRIDE')>HR Manual Attendance Overrides</option>
            <option value="PAYROLL_RUN" @selected(request('category') === 'PAYROLL_RUN')>Payroll Runs</option>
            <option value="ROLE_SECURITY_CHANGE" @selected(request('category') === 'ROLE_SECURITY_CHANGE')>Role & Security Changes</option>
        </select>

        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by actor name, employee ID, or audit remarks..."
               class="flex-1 border border-slate-300 rounded-lg px-3 py-2 outline-none focus:ring-1 focus:ring-teal-500">

        <button type="submit" class="px-4 py-2 bg-teal-700 hover:bg-teal-800 text-white font-semibold rounded-lg">
            Filter Logs
        </button>
    </form>
</div>

<!-- Immutable Audit Ledger Table -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                    <th class="py-2.5">Timestamp & IP</th>
                    <th class="py-2.5">Actor & Role</th>
                    <th class="py-2.5">Category</th>
                    <th class="py-2.5">Action & Compliance Details</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                            {{ $log->created_at->format('Y-m-d H:i:s') }}
                            <span class="block text-[10px] text-slate-400">IP: {{ $log->ip_address }}</span>
                        </td>
                        <td class="py-3 whitespace-nowrap">
                            <span class="font-semibold text-slate-900">{{ $log->actor_name }}</span>
                            <span class="block text-[10px] font-mono text-teal-700 font-bold">{{ $log->actor_role }}</span>
                        </td>
                        <td class="py-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold
                                {{ $log->event_category === 'ATTENDANCE_OVERRIDE' ? 'bg-amber-100 text-amber-800' : ($log->event_category === 'PAYROLL_RUN' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800') }}">
                                {{ $log->event_category }}
                            </span>
                        </td>
                        <td class="py-3">
                            <span class="font-bold text-slate-900">{{ $log->action_title }}</span>
                            <p class="text-[11px] text-slate-600 mt-0.5">{{ $log->details }}</p>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-8 text-center text-slate-400">
                            No audit events recorded yet. Perform a manual attendance override, payroll run, or role update to see entries appear here.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $logs->withQueryString()->links() }}
    </div>
</div>
@endsection