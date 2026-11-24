<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Department;
use App\Models\EmployeeDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HrmEmployeeController extends Controller
{
    public function index(Request $request)
    {
        $employees = Employee::with(['department', 'documents'])
            ->when($request->filled('dossier_status'), fn($q) => $q->where('dossier_status', $request->dossier_status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where('full_name', 'like', "%{$request->search}%")
                  ->orWhere('emp_code', 'like', "%{$request->search}%");
            })
            ->latest()
            ->paginate(20);

        $departments = Department::orderBy('name')->get();

        return view('hrm.index', compact('employees', 'departments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'emp_code'                 => 'required|string|max:30|unique:employees,emp_code',
            'biometric_pin'            => 'required|string|max:30|unique:employees,biometric_pin',
            'full_name'                => 'required|string|max:255',
            'department_id'            => 'required|exists:departments,id',
            'job_title'                => 'required|string|max:255',
            'employment_type'          => 'required|in:Permanent,Contract,Visiting Consultant',
            'shift_mode'               => 'required|in:FIXED,ROTATING,DUTY_24H,FLEXIBLE_SPLIT',
            'base_salary'              => 'required|numeric|min:0',
            'hire_date'                => 'required|date',
            'onboarding_docs_due_date' => 'nullable|date|after_or_equal:hire_date',
            'previous_employer_name'   => 'nullable|string|max:255',
            'previous_service_years'   => 'nullable|integer|min:0',
        ]);

        DB::transaction(function () use ($validated) {
            $employee = Employee::create([
                'emp_code'                 => $validated['emp_code'],
                'biometric_pin'            => $validated['biometric_pin'],
                'full_name'                => $validated['full_name'],
                'department_id'            => $validated['department_id'],
                'job_title'                => $validated['job_title'],
                'employment_type'          => $validated['employment_type'],
                'shift_mode'               => $validated['shift_mode'],
                'base_salary'              => $validated['base_salary'],
                'hire_date'                => $validated['hire_date'],
                'onboarding_docs_due_date' => $validated['onboarding_docs_due_date'] ?? now()->addDays(30),
                'previous_employer_name'   => $validated['previous_employer_name'] ?? null,
                'previous_service_years'   => $validated['previous_service_years'] ?? 0,
                'dossier_status'           => 'PARTIAL_GRACE_PERIOD',
            ]);

            // Default onboarding checklist for new hospital personnel
            $defaultDocs = [
                ['category' => 'PREVIOUS_EMPLOYMENT',  'document_type' => 'EXPERIENCE_LETTER',   'title' => 'Prior Hospital Service / Experience Letter', 'status' => 'PARTIAL_PENDING_ORIGINAL', 'is_mandatory' => false],
                ['category' => 'PREVIOUS_EMPLOYMENT',  'document_type' => 'CLEARANCE_LETTER',    'title' => 'Previous Employer Clearance & Tax Release', 'status' => 'MISSING', 'is_mandatory' => true],
                ['category' => 'ONBOARDING_MANDATORY', 'document_type' => 'MEDICAL_LICENSE',     'title' => 'MOH Professional Practice License', 'status' => 'VERIFIED', 'is_mandatory' => true],
                ['category' => 'ONBOARDING_MANDATORY', 'document_type' => 'DEGREE_DIPLOMA',      'title' => 'Authenticated Degree & Transcripts', 'status' => 'PARTIAL_PENDING_ORIGINAL', 'is_mandatory' => true],
                ['category' => 'ONBOARDING_MANDATORY', 'document_type' => 'EMPLOYMENT_CONTRACT', 'title' => 'Signed Hospital Employment Contract', 'status' => 'VERIFIED', 'is_mandatory' => true],
                ['category' => 'ONBOARDING_MANDATORY', 'document_type' => 'GUARANTOR_FORM',      'title' => 'Court-Registered Guarantor Form', 'status' => 'MISSING', 'is_mandatory' => true],
            ];

            foreach ($defaultDocs as $item) {
                EmployeeDocument::create([
                    'employee_id'   => $employee->id,
                    'category'      => $item['category'],
                    'document_type' => $item['document_type'],
                    'title'         => $item['title'],
                    'status'        => $item['status'],
                    'is_mandatory'  => $item['is_mandatory'],
                    'due_date'      => $employee->onboarding_docs_due_date,
                ]);
            }

            $employee->recalculateDossierStatus();
        });

        return redirect()->route('hrm.employees.index')->with('success', 'Employee onboarded and personnel dossier initialized.');
    }
}