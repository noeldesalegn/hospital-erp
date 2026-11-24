<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Http\Request;

class EmployeeDocumentController extends Controller
{
    public function showDossier(Employee $employee)
    {
        $employee->load(['department', 'documents']);
        $previousDocs   = $employee->documents->where('category', 'PREVIOUS_EMPLOYMENT');
        $onboardingDocs = $employee->documents->whereIn('category', ['ONBOARDING_MANDATORY', 'CERTIFICATION_LICENSE']);

        return view('hrm.dossier', compact('employee', 'previousDocs', 'onboardingDocs'));
    }

    public function storeDocument(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'category'      => 'required|in:PREVIOUS_EMPLOYMENT,ONBOARDING_MANDATORY,CERTIFICATION_LICENSE',
            'document_type' => 'required|string|max:60',
            'title'         => 'required|string|max:255',
            'status'        => 'required|in:VERIFIED,PARTIAL_PENDING_ORIGINAL,MISSING,EXPIRED,WAIVED',
            'is_mandatory'  => 'nullable|boolean',
            'due_date'      => 'nullable|date',
            'expiry_date'   => 'nullable|date',
            'hr_remarks'    => 'nullable|string|max:500',
            'document_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $filePath = null;
        if ($request->hasFile('document_file')) {
            $filePath = $request->file('document_file')->store("employee_dossiers/{$employee->emp_code}", 'public');
        }

        $employee->documents()->create([
            'category'      => $validated['category'],
            'document_type' => $validated['document_type'],
            'title'         => $validated['title'],
            'file_path'     => $filePath,
            'status'        => $validated['status'],
            'is_mandatory'  => $request->boolean('is_mandatory', true),
            'due_date'      => $validated['due_date'] ?? null,
            'expiry_date'   => $validated['expiry_date'] ?? null,
            'hr_remarks'    => $validated['hr_remarks'] ?? null,
        ]);

        $employee->recalculateDossierStatus();

        return back()->with('success', 'Document added to employee dossier.');
    }

    public function updateStatus(Request $request, EmployeeDocument $document)
    {
        $validated = $request->validate([
            'status'        => 'required|in:VERIFIED,PARTIAL_PENDING_ORIGINAL,MISSING,EXPIRED,WAIVED',
            'hr_remarks'    => 'nullable|string|max:500',
            'document_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        if ($request->hasFile('document_file')) {
            $document->file_path = $request->file('document_file')->store("employee_dossiers/{$document->employee->emp_code}", 'public');
        }

        $document->status     = $validated['status'];
        $document->hr_remarks = $validated['hr_remarks'] ?? $document->hr_remarks;
        $document->save();

        $document->employee->recalculateDossierStatus();

        return back()->with('success', "Document '{$document->title}' updated.");
    }
}