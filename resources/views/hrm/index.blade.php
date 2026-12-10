@extends('layouts.app')

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Hospital Staff & Personnel Dossiers</h2>
        <p class="text-xs text-slate-500 mt-0.5">Track employee biometric credentials, shifts, and document onboarding completeness</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left 2 Cols: Employee Directory -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold text-slate-900">Active Staff Registry</h3>
            <span class="text-xs text-slate-500">{{ $employees->total() }} Employees</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                        <th class="py-2.5">Code / PIN</th>
                        <th class="py-2.5">Staff Name & Title</th>
                        <th class="py-2.5">Shift</th>
                        <th class="py-2.5">Dossier File</th>
                        <th class="py-2.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($employees as $emp)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3 font-mono font-bold text-slate-900">
                                {{ $emp->emp_code }}
                                <span class="block font-normal text-slate-400 text-[10px]">PIN: {{ $emp->biometric_pin }}</span>
                            </td>
                            <td class="py-3">
                                <span class="font-semibold text-slate-900">{{ $emp->full_name }}</span>
                                <span class="block text-slate-500 text-[11px]">{{ $emp->job_title }} • {{ $emp->department->name ?? 'Unassigned' }}</span>
                            </td>
                            <td class="py-3">
                                <span class="px-2 py-0.5 rounded bg-slate-100 font-mono text-[10px] text-slate-700">
                                    {{ $emp->shift_mode }}
                                </span>
                            </td>
                            <td class="py-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold inline-block
                                    {{ $emp->dossier_status === 'COMPLETE' ? 'bg-emerald-100 text-emerald-800' : ($emp->dossier_status === 'MISSING_CRITICAL' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ $emp->dossier_status }} ({{ $emp->dossier_completion_percentage }}%)
                                </span>
                            </td>
                            <td class="py-3 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('hrm.employees.dossier', $emp) }}" 
                                   class="inline-block px-2.5 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-medium text-[11px] shadow-sm transition">
                                    Dossier
                                </a>
                                <a href="{{ route('hrm.employees.clearance.form', $emp) }}" 
                                   class="inline-block px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-700 hover:text-white text-rose-800 border border-rose-200 font-medium text-[11px] transition">
                                    📋 Clearance
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-slate-400">No employee records registered yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $employees->links() }}
        </div>
    </div>

    <!-- Right Col: Onboard New Employee (Supports Partial Paperwork) -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit">
        <h3 class="text-sm font-bold text-slate-900 mb-1">Onboard Staff Member</h3>
        <p class="text-[11px] text-slate-500 mb-4">Initializes default onboarding and historical documentation checklist.</p>

        <form action="{{ route('hrm.employees.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Emp Code</label>
                    <input type="text" name="emp_code" placeholder="EMP-1020" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">ZKTeco PIN</label>
                    <input type="text" name="biometric_pin" placeholder="1020" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Full Legal Name</label>
                <input type="text" name="full_name" placeholder="Dr. / Sr. / Ato..." required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Hospital Department</label>
                <select name="department_id" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Designation / Role</label>
                <input type="text" name="job_title" placeholder="e.g. Clinical Pharmacist" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Employment</label>
                    <select name="employment_type" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
                        <option value="Permanent">Permanent</option>
                        <option value="Contract">Contract</option>
                        <option value="Visiting Consultant">Visiting Consultant</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Shift Model</label>
                    <select name="shift_mode" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
                        <option value="FIXED">Fixed (8h)</option>
                        <option value="ROTATING">Rotating Ward</option>
                        <option value="DUTY_24H">24H Call Duty</option>
                        <option value="FLEXIBLE_SPLIT">Split Shifts</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Base Salary</label>
                    <input type="number" step="0.01" name="base_salary" placeholder="15000" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Hire Date</label>
                    <input type="date" name="hire_date" value="{{ date('Y-m-d') }}" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Previous Employer (Experience)</label>
                <input type="text" name="previous_employer_name" placeholder="Former hospital or clinic" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Grace Period Due Date for Missing Docs</label>
                <input type="date" name="onboarding_docs_due_date" value="{{ date('Y-m-d', strtotime('+30 days')) }}" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
            </div>

            <button type="submit" class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg shadow-sm transition">
                Create Staff & Seed Dossier
            </button>
        </form>
    </div>
    <!-- Hospital Departments Management Card -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-1">Hospital Departments & Units</h3>
        <p class="text-[11px] text-slate-500 mb-3">Add clinical wards or administrative units for staff assignment.</p>

        <form action="{{ route('hrm.departments.store') }}" method="POST" class="flex gap-2 mb-4 text-xs">
            @csrf
            <input type="text" name="name" placeholder="e.g. Dialysis Unit, NICU, MRI..." required
                   class="flex-1 border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
            <button type="submit" class="px-3 py-1.5 bg-teal-700 hover:bg-teal-800 text-white font-semibold rounded-lg shrink-0">
                + Add
            </button>
        </form>

        <div class="divide-y divide-slate-100 max-h-56 overflow-y-auto text-xs">
            @foreach($departments as $dept)
                <div class="py-2 flex items-center justify-between gap-2">
                    <span class="font-medium text-slate-800">{{ $dept->name }}</span>
                    <form action="{{ route('hrm.departments.destroy', $dept) }}" method="POST"
                          onsubmit="return confirm('Delete {{ $dept->name }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-600 hover:text-rose-800 text-[11px] font-semibold px-1.5 py-0.5 rounded hover:bg-rose-50">
                            Remove
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection