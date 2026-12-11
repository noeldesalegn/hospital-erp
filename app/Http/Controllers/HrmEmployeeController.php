<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Department;
use App\Models\EmployeeDocument;
use App\Models\EmployeeClearance;
use App\Models\ActivityAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
    public function showClearanceForm(Employee $employee)
    {
        $employee->load(['department', 'clearance']);
        return view('hrm.clearance_form', compact('employee'));
    }

    public function storeClearance(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'separation_type'         => 'required|in:RESIGNATION,TERMINATION,END_OF_CONTRACT,RETIREMENT',
            'last_working_day'        => 'required|date',
            'reason_notes'            => 'nullable|string|max:1000',
            'dept_head_status'        => 'required|in:CLEARED,PENDING,HOLD',
            'dept_head_remarks'       => 'nullable|string|max:255',
            'store_inventory_status'  => 'required|in:CLEARED,PENDING,HOLD',
            'store_inventory_remarks' => 'nullable|string|max:255',
            'STORE_MANAGER_it_status'    => 'required|in:CLEARED,PENDING,HOLD',
            'STORE_MANAGER_it_remarks'   => 'nullable|string|max:255',
            'finance_status'          => 'required|in:CLEARED,PENDING,HOLD',
            'finance_remarks'         => 'nullable|string|max:255',
            'hr_status'               => 'required|in:CLEARED,PENDING,HOLD',
            'hr_remarks'              => 'nullable|string|max:255',
            'unpaid_salary_days'      => 'required|numeric|min:0|max:31',
            'unused_leave_days'       => 'required|numeric|min:0|max:120',
            'deductions_etb'          => 'required|numeric|min:0',
            'deactivate_employee'     => 'nullable|boolean',
        ]);

        $allCleared = collect([
            $validated['dept_head_status'],
            $validated['store_inventory_status'],
            $validated['STORE_MANAGER_it_status'],
            $validated['finance_status'],
            $validated['hr_status'],
        ])->every(fn ($status) => $status === 'CLEARED');

        $existing = $employee->clearance;
        $clearanceNo = $existing?->clearance_no ?? ('CLR-' . date('Y') . '-' . str_pad((EmployeeClearance::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT));

        $clearance = EmployeeClearance::updateOrCreate(
            ['employee_id' => $employee->id],
            [
                'clearance_no'            => $clearanceNo,
                'separation_type'         => $validated['separation_type'],
                'last_working_day'        => $validated['last_working_day'],
                'reason_notes'            => $validated['reason_notes'] ?? null,
                'dept_head_status'        => $validated['dept_head_status'],
                'dept_head_remarks'       => $validated['dept_head_remarks'] ?? null,
                'store_inventory_status'  => $validated['store_inventory_status'],
                'store_inventory_remarks' => $validated['store_inventory_remarks'] ?? null,
                'STORE_MANAGER_it_status'    => $validated['STORE_MANAGER_it_status'],
                'STORE_MANAGER_it_remarks'   => $validated['STORE_MANAGER_it_remarks'] ?? null,
                'finance_status'          => $validated['finance_status'],
                'finance_remarks'         => $validated['finance_remarks'] ?? null,
                'hr_status'               => $validated['hr_status'],
                'hr_remarks'              => $validated['hr_remarks'] ?? null,
                'unpaid_salary_days'      => $validated['unpaid_salary_days'],
                'unused_leave_days'       => $validated['unused_leave_days'],
                'deductions_etb'          => $validated['deductions_etb'],
                'is_finalized'            => $allCleared,
                'issued_by'               => Auth::id(),
            ]
        );

        // Automatically deactivate employee from future payroll runs if requested or fully cleared
        if ($request->boolean('deactivate_employee') || $allCleared) {
            $employee->update(['is_active' => false]);
        }

        ActivityAuditLog::record(
            'HRM',
            "Exit Clearance Issued ({$clearance->clearance_no} — {$employee->full_name})",
            "Type: {$clearance->separation_type} | Last Day: {$clearance->last_working_day->format('Y-m-d')} | Finalized: " . ($allCleared ? 'YES' : 'HOLD')
        );

        return redirect()
            ->route('hrm.clearances.print', $clearance)
            ->with('success', "Clearance record {$clearance->clearance_no} saved.");
    }

    public function printClearance(EmployeeClearance $clearance)
    {
        $clearance->load(['employee.department', 'issuer']);
        return view('hrm.clearance_print', compact('clearance'));
    }
    public function storeDepartment(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:120|unique:departments,name',
            'code'        => 'nullable|string|max:20|unique:departments,code',
            'description' => 'nullable|string|max:255',
        ]);

        $department = Department::create([
            'name'        => $validated['name'],
            'code'        => $validated['code'] ?? strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $validated['name']), 0, 6)),
            'description' => $validated['description'] ?? null,
        ]);

        ActivityAuditLog::record(
            'HRM',
            "Created Hospital Department ({$department->name})",
            "Department Code: {$department->code}"
        );

        return back()->with('success', "Department '{$department->name}' added.");
    }

    public function updateDepartment(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:120|unique:departments,name,' . $department->id,
            'code'        => 'nullable|string|max:20|unique:departments,code,' . $department->id,
            'description' => 'nullable|string|max:255',
        ]);

        $department->update($validated);

        ActivityAuditLog::record(
            'HRM',
            "Updated Hospital Department (#{$department->id})",
            "Renamed/updated to {$department->name}"
        );

        return back()->with('success', "Department '{$department->name}' updated.");
    }

    public function destroyDepartment(Department $department)
    {
        if ($department->employees()->exists()) {
            return back()->with('error', "Cannot delete '{$department->name}' while staff members are still assigned to it.");
        }

        $name = $department->name;
        $department->delete();

        ActivityAuditLog::record(
            'HRM',
            "Deleted Hospital Department ({$name})",
            'Removed unused department from HRM registry.'
        );

        return back()->with('success', "Department '{$name}' removed.");
    }
}