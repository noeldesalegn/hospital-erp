@extends('layouts.app')

@section('content')
<!-- Header Bar -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Document & Correspondence Registry</h2>
        <p class="text-xs text-slate-500 mt-0.5">Central tracking ledger for incoming official letters, outgoing dispatches, internal hospital memos, and scanned attachments</p>
    </div>
    <div class="flex items-center gap-2 no-print">
        <a href="{{ route('correspondence.export.csv') }}" class="px-3.5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-lg shadow-sm">
            ⬇ Export Registry CSV
        </a>
        <button type="button" onclick="window.print()" class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm">
            🖨️ Print Logbook
        </button>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Incoming Letters</p>
        <p class="text-xl font-bold text-teal-700 font-mono mt-1">{{ $stats['incoming_total'] }}</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Outgoing Dispatches</p>
        <p class="text-xl font-bold text-slate-900 font-mono mt-1">{{ $stats['outgoing_total'] }}</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Internal Hospital Memos</p>
        <p class="text-xl font-bold text-indigo-700 font-mono mt-1">{{ $stats['internal_memos'] }}</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Pending Action / Reply</p>
        <p class="text-xl font-bold {{ $stats['action_required'] > 0 ? 'text-rose-600' : 'text-emerald-700' }} font-mono mt-1">
            {{ $stats['action_required'] }}
        </p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left Column: Register New Letter / Memo Form -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm h-fit no-print">
        <h3 class="text-sm font-bold text-slate-900 mb-1">+ Register Letter or Internal Memo</h3>
        <p class="text-[11px] text-slate-500 mb-4">Assigns an official sequential registry code (`IN-`, `OUT-`, `MEMO-`).</p>

        <form action="{{ route('correspondence.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
            @csrf

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Direction / Type</label>
                    <select name="direction" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                        <option value="INCOMING">Incoming Letter</option>
                        <option value="OUTGOING">Outgoing Letter</option>
                        <option value="INTERNAL_MEMO">Internal Memo</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Confidentiality</label>
                    <select name="confidentiality" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                        <option value="PUBLIC_ROUTINE">Routine / Official</option>
                        <option value="CONFIDENTIAL">Confidential</option>
                        <option value="STRICTLY_CONFIDENTIAL">Strictly Confidential</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Subject / Title</label>
                <input type="text" name="subject" placeholder="e.g. Regional Health Bureau Quarterly Inspection Directive" required
                       class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Sender / External Recipient</label>
                <input type="text" name="sender_or_recipient" placeholder="e.g. Dire Dawa Health Bureau / Medical Director" required
                       class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Routed Department</label>
                    <select name="department_id" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">External Ref # (Opt)</label>
                    <input type="text" name="external_ref_no" placeholder="HB/419/2026" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 font-mono">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Letter Date</label>
                    <input type="date" name="correspondence_date" value="{{ date('Y-m-d') }}" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Reply Due Date (Opt)</label>
                    <input type="date" name="response_due_date" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Initial Status</label>
                <select name="status" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="RECEIVED_PENDING">Received — Pending Review</option>
                    <option value="ACTION_REQUIRED">Action / Response Required</option>
                    <option value="RESPONDED_DISPATCHED">Dispatched / Responded</option>
                    <option value="ARCHIVED">Filed & Archived</option>
                </select>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Summary / Routing Minute</label>
                <textarea name="summary_notes" rows="2" placeholder="Key instructions or executive minute..." class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5"></textarea>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Scanned PDF / Image Attachment (Max 10MB)</label>
                <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                       class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
            </div>

            <button type="submit" class="w-full py-2.5 bg-teal-700 hover:bg-teal-800 text-white font-semibold rounded-lg shadow-sm transition">
                Record & Generate Registry Code
            </button>
        </form>
    </div>

    <!-- Right 2 Columns: Searchable Registry Logbook -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <h3 class="text-sm font-bold text-slate-900">Hospital Official Correspondence Logbook</h3>

            <!-- Search & Direction Filter -->
            <form action="{{ route('correspondence.index') }}" method="GET" class="flex flex-wrap items-center gap-2 text-xs no-print">
                <select name="direction" class="border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">All Directions</option>
                    <option value="INCOMING" @selected(request('direction') === 'INCOMING')>Incoming</option>
                    <option value="OUTGOING" @selected(request('direction') === 'OUTGOING')>Outgoing</option>
                    <option value="INTERNAL_MEMO" @selected(request('direction') === 'INTERNAL_MEMO')>Internal Memo</option>
                </select>

                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search ref #, subject, sender..."
                       class="border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">

                <button type="submit" class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg">
                    Search
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                        <th class="py-2.5">Registry # & Date</th>
                        <th class="py-2.5">Subject & Party</th>
                        <th class="py-2.5">Department</th>
                        <th class="py-2.5 text-right">Status & File</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($records as $rec)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold
                                    {{ $rec->direction === 'INCOMING' ? 'bg-teal-100 text-teal-800' : ($rec->direction === 'OUTGOING' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-800') }}">
                                    {{ $rec->registry_number }}
                                </span>
                                <span class="block text-[10px] font-mono text-slate-500 mt-1">{{ $rec->correspondence_date }}</span>
                                @if($rec->external_ref_no)
                                    <span class="block text-[10px] font-mono text-slate-400">Ref: {{ $rec->external_ref_no }}</span>
                                @endif
                            </td>

                            <td class="py-3">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-slate-900">{{ $rec->subject }}</span>
                                    @if($rec->confidentiality !== 'PUBLIC_ROUTINE')
                                        <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 text-[9px] font-bold uppercase">
                                            {{ str_replace('_', ' ', $rec->confidentiality) }}
                                        </span>
                                    @endif
                                </div>
                                <span class="block text-[11px] text-slate-600 mt-0.5">
                                    {{ $rec->direction === 'OUTGOING' ? 'To: ' : 'From: ' }} <strong>{{ $rec->sender_or_recipient }}</strong>
                                </span>
                                @if($rec->summary_notes)
                                    <p class="text-[10px] text-slate-500 mt-0.5 line-clamp-2">{{ $rec->summary_notes }}</p>
                                @endif
                            </td>

                            <td class="py-3">
                                <span class="font-medium text-slate-800">{{ $rec->department_name }}</span>
                                @if($rec->response_due_date)
                                    <span class="block text-[10px] text-rose-600 font-mono mt-0.5">Due: {{ $rec->response_due_date }}</span>
                                @endif
                            </td>

                            <td class="py-3 text-right space-y-1.5">
                                <form action="{{ route('correspondence.status', $rec->id) }}" method="POST" class="inline-block no-print">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" onchange="this.form.submit()"
                                            class="border border-slate-300 rounded px-2 py-1 text-[10px] font-semibold
                                            {{ $rec->status === 'ACTION_REQUIRED' ? 'bg-rose-50 text-rose-800 border-rose-300' : ($rec->status === 'RESPONDED_DISPATCHED' ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : 'bg-white text-slate-700') }}">
                                        <option value="RECEIVED_PENDING" @selected($rec->status === 'RECEIVED_PENDING')>Pending Review</option>
                                        <option value="ACTION_REQUIRED" @selected($rec->status === 'ACTION_REQUIRED')>Action Required</option>
                                        <option value="RESPONDED_DISPATCHED" @selected($rec->status === 'RESPONDED_DISPATCHED')>Dispatched / Replied</option>
                                        <option value="ARCHIVED" @selected($rec->status === 'ARCHIVED')>Archived</option>
                                    </select>
                                </form>

                                @if($rec->attachment_path)
                                    <div>
                                        <a href="{{ Storage::url($rec->attachment_path) }}" target="_blank"
                                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-semibold">
                                            📎 View Scan
                                        </a>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-slate-400">
                                No incoming letters, outgoing dispatches, or internal memos recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4 no-print">
            {{ $records->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection