<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\BiometricDevice;
use App\Models\AttendanceLog;
use App\Models\FixedAsset;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    // Inside database/seeders/DatabaseSeeder.php (at the top of run())
    public function run(): void
    {
        User::updateOrCreate(
    ['email' => 'admin@hospital.local'],
    [
        'name'      => 'Hospital System Administrator',
        'password'  => bcrypt('password123'),
        'role'      => 'ADMIN',
        'is_active' => true,
    ]
);

User::updateOrCreate(
    ['email' => 'hr@hospital.local'],
    [
        'name'      => 'HR Operations Manager',
        'password'  => bcrypt('password123'),
        'role'      => 'HR',
        'is_active' => true,
    ]
);

User::updateOrCreate(
    ['email' => 'finance@hospital.local'],
    [
        'name'      => 'Chief Financial Officer',
        'password'  => bcrypt('password123'),
        'role'      => 'FINANCE',
        'is_active' => true,
    ]
);

User::updateOrCreate(
    ['email' => 'biomed@hospital.local'],
    [
        'name'      => 'Biomedical & Assets Lead',
        'password'  => bcrypt('password123'),
        'role'      => 'BIOMEDICAL',
        'is_active' => true,
    ]
);
        // 1. Hospital Departments
        $deptEmergency = Department::create([
            'code'           => 'DEPT-EMERG',
            'name'           => 'Emergency & Trauma Care',
            'annual_budget'  => 3500000.00,
            'spent_budget'   => 450000.00,
        ]);

        $deptICU = Department::create([
            'code'           => 'DEPT-ICU',
            'name'           => 'Intensive Care Unit (ICU)',
            'annual_budget'  => 2800000.00,
            'spent_budget'   => 380000.00,
        ]);

        $deptBiomed = Department::create([
            'code'           => 'DEPT-BIOMED',
            'name'           => 'Biomedical & IT Engineering',
            'annual_budget'  => 1200000.00,
            'spent_budget'   => 160000.00,
        ]);

        $deptPharmacy = Department::create([
            'code'           => 'DEPT-PHARM',
            'name'           => 'Central Pharmacy & Stores',
            'annual_budget'  => 4200000.00,
            'spent_budget'   => 920000.00,
        ]);

        $deptAdmin = Department::create([
            'code'           => 'DEPT-ADMIN',
            'name'           => 'Hospital Administration & Finance',
            'annual_budget'  => 850000.00,
            'spent_budget'   => 120000.00,
        ]);

        // 2. Biometric Fingerprint Machines (ZKTeco)
        $mainTerminal = BiometricDevice::create([
            'name'          => 'Main Entrance ZKTeco iClock-880',
            'brand'         => 'ZKTeco',
            'protocol'      => 'LAN_SOCKET',
            'ip_address'    => '192.168.1.201',
            'port'          => 4370,
            'serial_number' => 'ZK-880-MAIN-01',
            'location'      => 'Hospital Reception & Main Gate',
            'is_online'     => true,
            'last_synced_at'=> Carbon::now(),
        ]);

        $icuTerminal = BiometricDevice::create([
            'name'          => 'ICU / Surgical Ward ZKTeco SpeedFace',
            'brand'         => 'ZKTeco',
            'protocol'      => 'LAN_SOCKET',
            'ip_address'    => '192.168.1.202',
            'port'          => 4370,
            'serial_number' => 'ZK-SPF-ICU-02',
            'location'      => 'ICU Scrub Station',
            'is_online'     => true,
            'last_synced_at'=> Carbon::now(),
        ]);

        // 3. Hospital Staff (Covering Fixed, Rotating, 24H Call, and Partial Dossiers)
        
        // Staff 1: Sr. Tigist Alemu (ICU Head Nurse - Partial Dossier in Grace Period)
        $emp1 = Employee::create([
            'emp_code'                 => 'EMP-1001',
            'biometric_pin'            => '1001',
            'full_name'                => 'Sr. Tigist Alemu',
            'department_id'            => $deptICU->id,
            'job_title'                => 'Senior ICU Head Nurse',
            'employment_type'          => 'Permanent',
            'shift_mode'               => 'ROTATING',
            'base_salary'              => 18500.00,
            'hire_date'                => Carbon::now()->subDays(12),
            'onboarding_docs_due_date' => Carbon::now()->addDays(18),
            'previous_employer_name'   => 'St. Paul Millennium Hospital',
            'previous_service_years'   => 4,
            'dossier_status'           => 'PARTIAL_GRACE_PERIOD',
            'is_active'                => true,
        ]);

        // Staff 2: Dr. Dawit Haile (Emergency Surgeon - 24H Duty Call - Complete Dossier)
        $emp2 = Employee::create([
            'emp_code'                 => 'EMP-1002',
            'biometric_pin'            => '1002',
            'full_name'                => 'Dr. Dawit Haile',
            'department_id'            => $deptEmergency->id,
            'job_title'                => 'Consultant Emergency Surgeon',
            'employment_type'          => 'Permanent',
            'shift_mode'               => 'DUTY_24H',
            'base_salary'              => 38000.00,
            'hire_date'                => Carbon::now()->subMonths(8),
            'onboarding_docs_due_date' => Carbon::now()->subMonths(7),
            'previous_employer_name'   => 'Black Lion Specialized Hospital',
            'previous_service_years'   => 6,
            'dossier_status'           => 'COMPLETE',
            'is_active'                => true,
        ]);

        // Staff 3: Eng. Robel Kassahun (Biomedical Lead - Fixed 8h - Missing Critical Docs)
        $emp3 = Employee::create([
            'emp_code'                 => 'EMP-1003',
            'biometric_pin'            => '1003',
            'full_name'                => 'Eng. Robel Kassahun',
            'department_id'            => $deptBiomed->id,
            'job_title'                => 'Biomedical Equipment Engineer',
            'employment_type'          => 'Contract',
            'shift_mode'               => 'FIXED',
            'base_salary'              => 22000.00,
            'hire_date'                => Carbon::now()->subDays(45),
            'onboarding_docs_due_date' => Carbon::now()->subDays(15), // Grace period elapsed
            'previous_employer_name'   => 'EPHI Medical Tech',
            'previous_service_years'   => 3,
            'dossier_status'           => 'MISSING_CRITICAL',
            'is_active'                => true,
        ]);

        // Staff 4: W/ro Selamawit Tadesse (Central Pharmacy Supervisor - Fixed 8h)
        $emp4 = Employee::create([
            'emp_code'                 => 'EMP-1004',
            'biometric_pin'            => '1004',
            'full_name'                => 'W/ro Selamawit Tadesse',
            'department_id'            => $deptPharmacy->id,
            'job_title'                => 'Chief Clinical Pharmacist',
            'employment_type'          => 'Permanent',
            'shift_mode'               => 'FIXED',
            'base_salary'              => 19500.00,
            'hire_date'                => Carbon::now()->subMonths(14),
            'onboarding_docs_due_date' => Carbon::now()->subMonths(13),
            'previous_employer_name'   => 'EFDA Medical Stores',
            'previous_service_years'   => 5,
            'dossier_status'           => 'COMPLETE',
            'is_active'                => true,
        ]);

        // 4. Employee Dossier Documents (Historical Records + Mandatory Onboarding Credentials)

        // Sr. Tigist (EMP-1001): 2 Verified, 1 Partial Copy, 1 Missing
        EmployeeDocument::insert([
            [
                'employee_id'   => $emp1->id,
                'category'      => 'PREVIOUS_EMPLOYMENT',
                'document_type' => 'EXPERIENCE_LETTER',
                'title'         => 'St. Paul Hospital 4-Year Service Experience Letter',
                'file_path'     => null,
                'status'        => 'VERIFIED',
                'is_mandatory'  => true,
                'due_date'      => Carbon::now()->addDays(18),
                'hr_remarks'    => 'Verified with St. Paul HR department via phone check.',
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ],
            [
                'employee_id'   => $emp1->id,
                'category'      => 'PREVIOUS_EMPLOYMENT',
                'document_type' => 'CLEARANCE_LETTER',
                'title'         => 'Former Employer Property & Tax Clearance',
                'file_path'     => null,
                'status'        => 'PARTIAL_PENDING_ORIGINAL',
                'is_mandatory'  => true,
                'due_date'      => Carbon::now()->addDays(18),
                'hr_remarks'    => 'Photocopy submitted during interview. Original pending stamp release.',
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ],
            [
                'employee_id'   => $emp1->id,
                'category'      => 'ONBOARDING_MANDATORY',
                'document_type' => 'MEDICAL_LICENSE',
                'title'         => 'MOH Registered Nursing Practice License (2026 Renewal)',
                'file_path'     => null,
                'status'        => 'VERIFIED',
                'is_mandatory'  => true,
                'due_date'      => Carbon::now()->addDays(18),
                'hr_remarks'    => 'Original checked against MOH online registry.',
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ],
            [
                'employee_id'   => $emp1->id,
                'category'      => 'ONBOARDING_MANDATORY',
                'document_type' => 'GUARANTOR_FORM',
                'title'         => 'Court-Authenticated Personal Employment Guarantor Form',
                'file_path'     => null,
                'status'        => 'MISSING',
                'is_mandatory'  => true,
                'due_date'      => Carbon::now()->addDays(18),
                'hr_remarks'    => 'Awaiting signature from guarantor employer.',
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ],
        ]);

        // Dr. Dawit (EMP-1002): All Verified
        EmployeeDocument::insert([
            [
                'employee_id'   => $emp2->id,
                'category'      => 'PREVIOUS_EMPLOYMENT',
                'document_type' => 'EXPERIENCE_LETTER',
                'title'         => 'Black Lion Surgical Residency & Fellow Certificate',
                'file_path'     => null,
                'status'        => 'VERIFIED',
                'is_mandatory'  => true,
                'due_date'      => null,
                'hr_remarks'    => 'Authenticated copy filed.',
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ],
            [
                'employee_id'   => $emp2->id,
                'category'      => 'ONBOARDING_MANDATORY',
                'document_type' => 'DEGREE_DIPLOMA',
                'title'         => 'MD & Specialty Surgery Board Certifications',
                'file_path'     => null,
                'status'        => 'VERIFIED',
                'is_mandatory'  => true,
                'due_date'      => null,
                'hr_remarks'    => 'Apostilled diplomas verified.',
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ],
            [
                'employee_id'   => $emp2->id,
                'category'      => 'ONBOARDING_MANDATORY',
                'document_type' => 'MEDICAL_LICENSE',
                'title'         => 'MOH Specialist Surgeon License (Active)',
                'file_path'     => null,
                'status'        => 'VERIFIED',
                'is_mandatory'  => true,
                'due_date'      => null,
                'hr_remarks'    => 'Active registration confirmed.',
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ],
            [
                'employee_id'   => $emp2->id,
                'category'      => 'ONBOARDING_MANDATORY',
                'document_type' => 'EMPLOYMENT_CONTRACT',
                'title'         => 'Full-Time Consultant Surgeon Employment Agreement',
                'file_path'     => null,
                'status'        => 'VERIFIED',
                'is_mandatory'  => true,
                'due_date'      => null,
                'hr_remarks'    => 'Signed and stamped.',
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ],
        ]);

        // 5. Initial Biometric & Manual Attendance Logs
        AttendanceLog::insert([
            [
                'employee_id'        => $emp1->id,
                'biometric_device_id'=> $icuTerminal->id,
                'punch_time'         => Carbon::today()->setTime(7, 56, 12),
                'check_out_time'     => Carbon::today()->setTime(16, 15, 00),
                'punch_state'        => 0,
                'source'             => 'BIOMETRIC_LAN',
                'shift_type'         => 'ROTATING_SHIFT',
                'worked_hours'       => 8.25,
                'overtime_hours'     => 0.25,
                'is_manual_override' => false,
                'manual_reason'      => null,
                'manual_remarks'     => 'Biometric LAN Socket Verified',
                'entered_by'         => null,
                'created_at'         => Carbon::now(),
                'updated_at'         => Carbon::now(),
            ],
            [
                'employee_id'        => $emp2->id,
                'biometric_device_id'=> null,
                'punch_time'         => Carbon::yesterday()->setTime(8, 00, 00),
                'check_out_time'     => Carbon::today()->setTime(8, 00, 00),
                'punch_state'        => 0,
                'source'             => 'HR_MANUAL_ENTRY',
                'shift_type'         => 'DUTY_24H',
                'worked_hours'       => 24.00,
                'overtime_hours'     => 8.00,
                'is_manual_override' => true,
                'manual_reason'      => 'FIELD_DUTY_AMBULANCE',
                'manual_remarks'     => 'Continuous Emergency Surgery & Trauma Call Duty signed by Chief of Surgery',
                'entered_by'         => 1,
                'created_at'         => Carbon::now(),
                'updated_at'         => Carbon::now(),
            ],
            [
                'employee_id'        => $emp4->id,
                'biometric_device_id'=> $mainTerminal->id,
                'punch_time'         => Carbon::today()->setTime(8, 02, 45),
                'check_out_time'     => Carbon::today()->setTime(17, 05, 10),
                'punch_state'        => 0,
                'source'             => 'BIOMETRIC_LAN',
                'shift_type'         => 'REGULAR_8H',
                'worked_hours'       => 8.00,
                'overtime_hours'     => 0.00,
                'is_manual_override' => false,
                'manual_reason'      => null,
                'manual_remarks'     => 'Biometric LAN Socket Verified',
                'entered_by'         => null,
                'created_at'         => Carbon::now(),
                'updated_at'         => Carbon::now(),
            ],
        ]);

        // 6. Configurable Payroll Tax Brackets
        DB::table('payroll_tax_brackets')->insert([
            ['min_salary' => 0.00,     'max_salary' => 600.00,    'rate_percent' => 0.00,  'deduction' => 0.00,    'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['min_salary' => 601.00,   'max_salary' => 1650.00,   'rate_percent' => 10.00, 'deduction' => 60.00,   'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['min_salary' => 1651.00,  'max_salary' => 3200.00,   'rate_percent' => 15.00, 'deduction' => 142.50,  'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['min_salary' => 3201.00,  'max_salary' => 5250.00,   'rate_percent' => 20.00, 'deduction' => 302.50,  'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['min_salary' => 5251.00,  'max_salary' => 7800.00,   'rate_percent' => 25.00, 'deduction' => 565.00,   'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['min_salary' => 7801.00,  'max_salary' => 10900.00,  'rate_percent' => 30.00, 'deduction' => 955.00,   'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['min_salary' => 10901.00, 'max_salary' => null,      'rate_percent' => 35.00, 'deduction' => 1500.00,  'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
        ]);

        // 7. Dynamic Procurement Approval Workflow
        $wfId = DB::table('approval_workflows')->insertGetId([
            'module_key' => 'PROCUREMENT_PO',
            'name'       => 'Hospital Requisition to Purchase Order Chain',
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        DB::table('approval_workflow_steps')->insert([
            ['approval_workflow_id' => $wfId, 'step_order' => 1, 'role_name' => 'Department Head / Unit In-Charge', 'min_amount_threshold' => 0.00,       'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['approval_workflow_id' => $wfId, 'step_order' => 2, 'role_name' => 'Store & Inventory Verification',    'min_amount_threshold' => 0.00,       'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['approval_workflow_id' => $wfId, 'step_order' => 3, 'role_name' => 'Finance & Budget Control',          'min_amount_threshold' => 5000.00,    'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['approval_workflow_id' => $wfId, 'step_order' => 4, 'role_name' => 'Hospital Medical Director / CEO',   'min_amount_threshold' => 25000.00,   'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
        ]);

        // 8. Fixed Assets with Code-128 Barcode Tags
        FixedAsset::create([
            'asset_tag'           => 'MED-EQ-0940',
            'barcode_value'       => 'MED-EQ-0940',
            'name'                => 'Mindray SV300 ICU Ventilator',
            'category'            => 'Biomedical / Life Support',
            'department_id'       => $deptICU->id,
            'purchase_date'       => Carbon::now()->subMonths(18),
            'purchase_cost'       => 450000.00,
            'salvage_value'       => 45000.00,
            'useful_life_years'   => 5,
            'depreciation_method' => 'STRAIGHT_LINE',
            'condition_status'    => 'OPERATIONAL',
        ]);

        FixedAsset::create([
            'asset_tag'           => 'MED-EQ-1022',
            'barcode_value'       => 'MED-EQ-1022',
            'name'                => 'Defibrillator & Multi-Parameter Monitor',
            'category'            => 'Emergency Resuscitation',
            'department_id'       => $deptEmergency->id,
            'purchase_date'       => Carbon::now()->subMonths(6),
            'purchase_cost'       => 185000.00,
            'salvage_value'       => 15000.00,
            'useful_life_years'   => 4,
            'depreciation_method' => 'DECLINING_BALANCE',
            'condition_status'    => 'OPERATIONAL',
        ]);
    }
}