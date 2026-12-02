<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\ActivityAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CorrespondenceController extends Controller
{
    public function index(Request $request)
    {
        $departments = Department::orderBy('name')->get();

        $query = DB::table('hospital_correspondences as c')
            ->join('departments as d', 'c.department_id', '=', 'd.id')
            ->select('c.*', 'd.name as department_name');

        if ($request->filled('direction')) {
            $query->where('c.direction', $request->direction);
        }

        if ($request->filled('status')) {
            $query->where('c.status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('c.registry_number', 'like', "%{$search}%")
                  ->orWhere('c.external_ref_no', 'like', "%{$search}%")
                  ->orWhere('c.subject', 'like', "%{$search}%")
                  ->orWhere('c.sender_or_recipient', 'like', "%{$search}%");
            });
        }

        $records = $query->latest('c.correspondence_date')->latest('c.id')->paginate(20);

        $stats = [
            'incoming_total'  => DB::table('hospital_correspondences')->where('direction', 'INCOMING')->count(),
            'outgoing_total'  => DB::table('hospital_correspondences')->where('direction', 'OUTGOING')->count(),
            'internal_memos'  => DB::table('hospital_correspondences')->where('direction', 'INTERNAL_MEMO')->count(),
            'action_required' => DB::table('hospital_correspondences')->where('status', 'ACTION_REQUIRED')->count(),
        ];

        return view('correspondence.index', compact('departments', 'records', 'stats'));
    }

    /**
     * Register a new Incoming Letter, Outgoing Dispatch, or Internal Memo
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'direction'           => 'required|in:INCOMING,OUTGOING,INTERNAL_MEMO',
            'external_ref_no'     => 'nullable|string|max:100',
            'confidentiality'     => 'required|in:PUBLIC_ROUTINE,CONFIDENTIAL,STRICTLY_CONFIDENTIAL',
            'subject'             => 'required|string|max:255',
            'sender_or_recipient' => 'required|string|max:255',
            'department_id'       => 'required|exists:departments,id',
            'correspondence_date' => 'required|date',
            'response_due_date'   => 'nullable|date|after_or_equal:correspondence_date',
            'summary_notes'       => 'nullable|string|max:2000',
            'status'              => 'required|in:RECEIVED_PENDING,ACTION_REQUIRED,RESPONDED_DISPATCHED,ARCHIVED',
            'attachment'          => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
        ]);

        $prefix = match ($validated['direction']) {
            'INCOMING'      => 'IN',
            'OUTGOING'      => 'OUT',
            'INTERNAL_MEMO' => 'MEMO',
        };

        $registryNumber = "{$prefix}-" . date('Y') . '-' . rand(1000, 9999);
        $attachmentPath = null;

        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('correspondence_scans', 'public');
        }

        DB::table('hospital_correspondences')->insert([
            'registry_number'     => $registryNumber,
            'external_ref_no'     => $validated['external_ref_no'] ?? null,
            'direction'           => $validated['direction'],
            'confidentiality'     => $validated['confidentiality'],
            'subject'             => $validated['subject'],
            'sender_or_recipient' => $validated['sender_or_recipient'],
            'department_id'       => $validated['department_id'],
            'correspondence_date' => $validated['correspondence_date'],
            'response_due_date'   => $validated['response_due_date'] ?? null,
            'summary_notes'       => $validated['summary_notes'] ?? null,
            'attachment_path'     => $attachmentPath,
            'status'              => $validated['status'],
            'logged_by'           => auth()->user()->name ?? 'Registry Officer',
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        if ($validated['confidentiality'] === 'STRICTLY_CONFIDENTIAL') {
            ActivityAuditLog::record(
                'ROLE_SECURITY_CHANGE',
                "Strictly Confidential Correspondence Logged ({$registryNumber})",
                "Subject: {$validated['subject']} | Party: {$validated['sender_or_recipient']}"
            );
        }

        return back()->with('success', "Correspondence registered under tracking number {$registryNumber}.");
    }

    /**
     * Update Routing / Processing Status
     */
    public function updateStatus(Request $request, int $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:RECEIVED_PENDING,ACTION_REQUIRED,RESPONDED_DISPATCHED,ARCHIVED',
        ]);

        DB::table('hospital_correspondences')
            ->where('id', $id)
            ->update([
                'status'     => $validated['status'],
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Correspondence status updated.');
    }

    /**
     * Export Correspondence Register as CSV
     */
    public function exportCsv()
    {
        $rows = DB::table('hospital_correspondences as c')
            ->join('departments as d', 'c.department_id', '=', 'd.id')
            ->select('c.*', 'd.name as department_name')
            ->orderByDesc('c.correspondence_date')
            ->get();

        $filename = 'Hospital_Correspondence_Registry_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Registry #',
                'Direction',
                'Date',
                'External Ref #',
                'Sender / Recipient',
                'Routed Department',
                'Subject',
                'Confidentiality',
                'Due Date',
                'Status',
                'Logged By',
            ]);

            foreach ($rows as $r) {
                fputcsv($handle, [
                    $r->registry_number,
                    $r->direction,
                    $r->correspondence_date,
                    $r->external_ref_no ?? '-',
                    $r->sender_or_recipient,
                    $r->department_name,
                    $r->subject,
                    $r->confidentiality,
                    $r->response_due_date ?? '-',
                    $r->status,
                    $r->logged_by,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}