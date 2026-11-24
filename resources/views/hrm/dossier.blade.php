@extends('layouts.app')

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6 pb-4 border-b border-slate-200">
    <div>
        <a href="{{ route('hrm.employees.index') }}" class="text-xs font-semibold text-teal-700 hover:underline inline-flex items-center gap-1 mb-1">
            &larr; Back to Staff Directory
        </a>
        <h2 class="text-xl font-bold text-slate-900">{{ $employee->full_name }} ({{ $employee->emp_code }})</h2>
        <p class="text-xs text-slate-500">
            {{ $employee->job_title }} • {{ $employee->department->name }} • PIN: <span class="font-mono">{{ $employee->biometric_pin }}</span>
        </p>
    </div>
    <div class="flex items-center gap-3">
        <div class="text-right">
            <span class="px-3 py-1 rounded-full text-xs font-bold inline-block
                {{ $employee->dossier_status === 'COMPLETE' ? 'bg-emerald-100 text-emerald-800' : ($employee->dossier_status === 'MISSING_CRITICAL' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                {{ $employee->dossier_status }} ({{ $employee->dossier_completion_percentage }}%)
            </span>
            <p class="text-[11px] text-slate-400 mt-1">
                Grace Period: {{ optional($employee->onboarding_docs_due_date)->format('Y-m-d') ?? 'None' }}
            </p>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left 2 Cols: Part A and Part B Document Tables -->
    <div class="lg:col-span-2 space-y-6">

        <!-- Part A: Historical Experience & Previous Employment -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-bold text-slate-900">
                    Part A: Historical Experience & Prior Clearances
                </h3>
                <span class="text-[11px] text-slate-400">Past Employer: {{ $employee->previous_employer_name ?? 'None' }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                            <th class="py-2">Document Item</th>
                            <th class="py-2">Status</th>
                            <th class="py-2">Attached File</th>
                            <th class="py-2 text-right">Update Status / File</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($previousDocs as $doc)
                            <tr>
                                <td class="py-3 font-medium text-slate-900">
                                    {{ $doc->title }}
                                    <span class="block text-[10px] text-slate-400">{{ $doc->document_type }}</span>
                                </td>
                                <td class="py-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold
                                        {{ $doc->status === 'VERIFIED' ? 'bg-emerald-100 text-emerald-800' : ($doc->status === 'MISSING' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                        {{ $doc->status }}
                                    </span>
                                </td>
                                <td class="py-3">
                                    @if($doc->file_path)
                                        <a href="{{ asset('storage/' . $doc->file_path) }}" target="_blank" class="text-teal-600 hover:underline font-semibold">
                                            View Upload &rarr;
                                        </a>
                                    @else
                                        <span class="text-slate-400">No file</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <form action="{{ route('hrm.documents.status', $doc) }}" method="POST" enctype="multipart/form-data" class="inline-flex items-center gap-1.5 justify-end">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="border border-slate-300 rounded px-1.5 py-1 text-[11px]">
                                            @foreach(['VERIFIED', 'PARTIAL_PENDING_ORIGINAL', 'MISSING', 'WAIVED'] as $st)
                                                <option value="{{ $st }}" @selected($doc->status === $st)>{{ $st }}</option>
                                            @endforeach
                                        </select>
                                        <input type="file" name="document_file" class="w-28 text-[10px]">
                                        <button type="submit" class="px-2 py-1 bg-slate-900 text-white rounded text-[11px] font-semibold">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-4 text-center text-slate-400">No historical records tracked.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Part B: Mandatory Hospital Onboarding Documents -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-3">
                Part B: Mandatory Onboarding Credentials & Practice Licenses
            </h3>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                            <th class="py-2">Mandatory Requirement</th>
                            <th class="py-2">Status</th>
                            <th class="py-2">Document File</th>
                            <th class="py-2 text-right">Update Status / File</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($onboardingDocs as $doc)
                            <tr>
                                <td class="py-3 font-medium text-slate-900">
                                    {{ $doc->title }}
                                    @if($doc->is_mandatory)
                                        <span class="text-rose-500 font-bold ml-1">*Mandatory</span>
                                    @endif
                                    <span class="block text-[10px] text-slate-400">Due: {{ optional($doc->due_date)->format('Y-m-d') ?? 'N/A' }}</span>
                                </td>
                                <td class="py-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold
                                        {{ $doc->status === 'VERIFIED' ? 'bg-emerald-100 text-emerald-800' : ($doc->status === 'MISSING' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                        {{ $doc->status }}
                                    </span>
                                </td>
                                <td class="py-3">
                                    @if($doc->file_path)
                                        <a href="{{ asset('storage/' . $doc->file_path) }}" target="_blank" class="text-teal-600 hover:underline font-semibold">
                                            View Upload &rarr;
                                        </a>
                                    @else
                                        <span class="text-slate-400">Pending upload</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <form action="{{ route('hrm.documents.status', $doc) }}" method="POST" enctype="multipart/form-data" class="inline-flex items-center gap-1.5 justify-end">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="border border-slate-300 rounded px-1.5 py-1 text-[11px]">
                                            @foreach(['VERIFIED', 'PARTIAL_PENDING_ORIGINAL', 'MISSING', 'WAIVED'] as $st)
                                                <option value="{{ $st }}" @selected($doc->status === $st)>{{ $st }}</option>
                                            @endforeach
                                        </select>
                                        <input type="file" name="document_file" class="w-28 text-[10px]">
                                        <button type="submit" class="px-2 py-1 bg-slate-900 text-white rounded text-[11px] font-semibold">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-4 text-center text-slate-400">No onboarding documents cataloged.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Col: Upload New Document -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit">
        <h3 class="text-sm font-bold text-slate-900 mb-1">+ Append Dossier Record</h3>
        <p class="text-[11px] text-slate-500 mb-4">Attach verified certificates, degrees, or licenses to this staff member.</p>

        <form action="{{ route('hrm.employees.documents.store', $employee) }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Category</label>
                <select name="category" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
                    <option value="ONBOARDING_MANDATORY">Part B: Onboarding Credential</option>
                    <option value="PREVIOUS_EMPLOYMENT">Part A: Historical Experience Record</option>
                    <option value="CERTIFICATION_LICENSE">Continuous Education / CPD</option>
                </select>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Document Type Code</label>
                <input type="text" name="document_type" placeholder="e.g. MOH_LICENSE_RENEWAL" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Document Label / Title</label>
                <input type="text" name="title" placeholder="e.g. 2026 Active Practice License" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Status</label>
                    <select name="status" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
                        <option value="VERIFIED">VERIFIED</option>
                        <option value="PARTIAL_PENDING_ORIGINAL">PARTIAL COPY</option>
                        <option value="MISSING">MISSING</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Grace Due Date</label>
                    <input type="date" name="due_date" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Upload File (PDF / PNG / JPG)</label>
                <input type="file" name="document_file" class="w-full border border-slate-300 rounded-lg px-2 py-1.5 text-[11px]">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">HR Remarks / Verification Note</label>
                <textarea name="hr_remarks" rows="2" placeholder="e.g. Sighted original degree certificate on file." class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-teal-500 outline-none"></textarea>
            </div>

            <button type="submit" class="w-full py-2.5 bg-teal-600 hover:bg-teal-700 text-white font-semibold rounded-lg shadow-sm transition">
                Add Document & Recalculate
            </button>
        </form>
    </div>
</div>
@endsection