@extends('layouts.app')

@section('content')
@php $c = $employee->clearance; @endphp

<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Employee Separation & Exit Clearance</h2>
        <p class="text-xs text-slate-500 mt-0.5">
            Offboarding checklist for <strong class="text-slate-800">{{ $employee->full_name }}</strong> ({{ $employee->emp_code }} — {{ $employee->job_title }})
        </p>
    </div>
    <div class="flex items-center gap-2">
        @if($c)
            <a href="{{ route('hrm.clearances.print', $c) }}" target="_blank"
               class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg">
                🖨️ View Full-Page Clearance Certificate
            </a>
        @endif
        <a href="{{ route('hrm.employees.index') }}" class="px-3.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold rounded-lg">
            ← Back to Staff Directory
        </a>
    </div>
</div>

<form action="{{ route('hrm.employees.clearance.store', $employee) }}" method="POST" class="space-y-6">
    @csrf

    <!-- 1. Separation Details -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">1. Separation & Termination Details</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Separation Reason</label>
                <select name="separation_type" required class="w-full border border-slate-300 rounded-lg px-2.5 py-2 bg-white">
                    <option value="RESIGNATION" @selected(($c->separation_type ?? '') === 'RESIGNATION')>Voluntary Resignation (Quit)</option>
                    <option value="TERMINATION" @selected(($c->separation_type ?? '') === 'TERMINATION')>Termination / Dismissal (Fired)</option>
                    <option value="END_OF_CONTRACT" @selected(($c->separation_type ?? '') === 'END_OF_CONTRACT')>End of Fixed-Term Contract</option>
                    <option value="RETIREMENT" @selected(($c->separation_type ?? '') === 'RETIREMENT')>Official Retirement</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Official Last Working Day</label>
                <input type="date" name="last_working_day" value="{{ $c?->last_working_day?->format('Y-m-d') ?? date('Y-m-d') }}" required
                       class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <div class="flex items-end">
                <label class="inline-flex items-center gap-2 p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 font-semibold w-full cursor-pointer">
                    <input type="checkbox" name="deactivate_employee" value="1" checked class="rounded text-rose-600">
                    Deactivate Staff & Exclude from Future Payroll
                </label>
            </div>
            <div class="md:col-span-3">
                <label class="block font-semibold text-slate-700 mb-1">HR Separation Remarks / Notice Period Compliance</label>
                <textarea name="reason_notes" rows="2" placeholder="e.g. 30-day statutory notice served in full; handover completed to acting head nurse."
                          class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">{{ $c->reason_notes ?? '' }}</textarea>
            </div>
        </div>
    </div>

    <!-- 2. Inter-Departmental Handover Sign-Offs -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-1">2. Inter-Departmental Clearance Verification</h3>
        <p class="text-[11px] text-slate-500 mb-4">All 5 hospital units must be marked CLEARED before the final clearance certificate is stamped FINALIZED.</p>

        @php
            $units = [
                ['key' => 'dept_head',       'label' => '1. Clinical / Administrative Department Head', 'hint' => 'Duty roster handover, ward keys, patient charts, narcotic keys'],
                ['key' => 'store_inventory', 'label' => '2. Central Medical Store & Inventory',        'hint' => 'Uniforms, scrubs, tools, unreturned SIV store issues'],
                ['key' => 'biomedical_it',   'label' => '3. Biomedical Engineering & ICT Unit',        'hint' => 'Hospital laptop, radio, medical devices, ERP & biometric PIN revocation'],
                ['key' => 'finance',         'label' => '4. Finance, Cashier & Credit Office',         'hint' => 'Salary advances, petty cash float, staff medical credit balance'],
                ['key' => 'hr',              'label' => '5. Human Resource Management (HRM)',          'hint' => 'Hospital Staff ID badge, medical insurance card, pension file'],
            ];
        @endphp

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                        <th class="py-2">Clearing Department</th>
                        <th class="py-2 w-40">Status</th>
                        <th class="py-2">Clearance Remarks / Outstanding Liability</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($units as $u)
                        @php
                            $statusField  = $u['key'] . '_status';
                            $remarksField = $u['key'] . '_remarks';
                            $currentVal   = $c->$statusField ?? 'CLEARED';
                        @endphp
                        <tr>
                            <td class="py-3 pr-3">
                                <span class="font-bold text-slate-900">{{ $u['label'] }}</span>
                                <span class="block text-[11px] text-slate-500">{{ $u['hint'] }}</span>
                            </td>
                            <td class="py-3 pr-3">
                                <select name="{{ $statusField }}" class="w-full border border-slate-300 rounded-lg px-2 py-1.5 font-semibold bg-white">
                                    <option value="CLEARED" @selected($currentVal === 'CLEARED')>✅ CLEARED</option>
                                    <option value="PENDING" @selected($currentVal === 'PENDING')>⏳ PENDING</option>
                                    <option value="HOLD" @selected($currentVal === 'HOLD')>🛑 HOLD (Liability)</option>
                                </select>
                            </td>
                            <td class="py-3">
                                <input type="text" name="{{ $remarksField }}" value="{{ $c->$remarksField ?? 'No pending items or liabilities.' }}"
                                       class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. Final Terminal Settlement Calculation Inputs -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">3. Final Terminal Pay & Leave Encashment Figures</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Unpaid Worked Days (Current Month)</label>
                <input type="number" step="0.5" name="unpaid_salary_days" value="{{ $c->unpaid_salary_days ?? 0 }}" required
                       class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 font-mono">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Accrued Unused Annual Leave (Days)</label>
                <input type="number" step="0.5" name="unused_leave_days" value="{{ $c->unused_leave_days ?? 0 }}" required
                       class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 font-mono">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Total Liability Deductions (ETB)</label>
                <input type="number" step="0.01" name="deductions_etb" value="{{ $c->deductions_etb ?? 0 }}" required
                       class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 font-mono">
            </div>
        </div>

        <div class="mt-5 flex justify-end">
            <button type="submit" class="px-5 py-2.5 bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold rounded-lg shadow-sm transition">
                Save & Generate Full-Page Clearance Certificate →
            </button>
        </div>
    </div>
</form>
@endsection