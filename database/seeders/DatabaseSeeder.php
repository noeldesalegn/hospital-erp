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
use App\Models\ActivityAuditLog;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // =====================================================================
        // 0. SYSTEM USERS & ROLES
        // =====================================================================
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

        // =====================================================================
        // 1. HOSPITAL DEPARTMENTS
        // =====================================================================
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

        // =====================================================================
        // 2. BIOMETRIC FINGERPRINT MACHINES (ZKTeco)
        // =====================================================================
        $mainTerminal = BiometricDevice::create([
            'name'           => 'Main Entrance ZKTeco iClock-880',
            'brand'          => 'ZKTeco',
            'protocol'       => 'LAN_SOCKET',
            'ip_address'     => '192.168.1.201',
            'port'           => 4370,
            'serial_number'  => 'ZK-880-MAIN-01',
            'location'       => 'Hospital Reception & Main Gate',
            'is_online'      => true,
            'last_synced_at' => Carbon::now(),
        ]);

        $icuTerminal = BiometricDevice::create([
            'name'           => 'ICU / Surgical Ward ZKTeco SpeedFace',
            'brand'          => 'ZKTeco',
            'protocol'       => 'LAN_SOCKET',
            'ip_address'     => '192.168.1.202',
            'port'           => 4370,
            'serial_number'  => 'ZK-SPF-ICU-02',
            'location'       => 'ICU Scrub Station',
            'is_online'      => true,
            'last_synced_at' => Carbon::now(),
        ]);

        // =====================================================================
        // 3. HOSPITAL STAFF & DOSSIERS
        // =====================================================================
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
            'onboarding_docs_due_date' => Carbon::now()->subDays(15),
            'previous_employer_name'   => 'EPHI Medical Tech',
            'previous_service_years'   => 3,
            'dossier_status'           => 'MISSING_CRITICAL',
            'is_active'                => true,
        ]);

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

        // Employee Dossier Documents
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
        ]);

        // =====================================================================
        // 4. INITIAL BIOMETRIC & MANUAL ATTENDANCE LOGS
        // =====================================================================
        AttendanceLog::insert([
            [
                'employee_id'         => $emp1->id,
                'biometric_device_id' => $icuTerminal->id,
                'punch_time'          => Carbon::today()->setTime(7, 56, 12),
                'check_out_time'      => Carbon::today()->setTime(16, 15, 00),
                'punch_state'         => 0,
                'source'              => 'BIOMETRIC_LAN',
                'shift_type'          => 'ROTATING_SHIFT',
                'worked_hours'        => 8.25,
                'overtime_hours'      => 0.25,
                'is_manual_override'  => false,
                'manual_reason'       => null,
                'manual_remarks'      => 'Biometric LAN Socket Verified',
                'entered_by'          => null,
                'created_at'          => Carbon::now(),
                'updated_at'          => Carbon::now(),
            ],
            [
                'employee_id'         => $emp2->id,
                'biometric_device_id' => null,
                'punch_time'          => Carbon::yesterday()->setTime(8, 00, 00),
                'check_out_time'      => Carbon::today()->setTime(8, 00, 00),
                'punch_state'         => 0,
                'source'              => 'HR_MANUAL_ENTRY',
                'shift_type'          => 'DUTY_24H',
                'worked_hours'        => 24.00,
                'overtime_hours'      => 8.00,
                'is_manual_override'  => true,
                'manual_reason'       => 'FIELD_DUTY_AMBULANCE',
                'manual_remarks'      => 'Continuous Emergency Surgery & Trauma Call Duty signed by Chief of Surgery',
                'entered_by'          => 1,
                'created_at'          => Carbon::now(),
                'updated_at'          => Carbon::now(),
            ],
            [
                'employee_id'         => $emp4->id,
                'biometric_device_id' => $mainTerminal->id,
                'punch_time'          => Carbon::today()->setTime(8, 02, 45),
                'check_out_time'      => Carbon::today()->setTime(17, 05, 10),
                'punch_state'         => 0,
                'source'              => 'BIOMETRIC_LAN',
                'shift_type'          => 'REGULAR_8H',
                'worked_hours'        => 8.00,
                'overtime_hours'      => 0.00,
                'is_manual_override'  => false,
                'manual_reason'       => null,
                'manual_remarks'      => 'Biometric LAN Socket Verified',
                'entered_by'          => null,
                'created_at'          => Carbon::now(),
                'updated_at'          => Carbon::now(),
            ],
        ]);

        // =====================================================================
        // 5. CONFIGURABLE PAYROLL TAX BRACKETS
        // =====================================================================
        DB::table('payroll_tax_brackets')->insert([
            ['min_salary' => 0.00,     'max_salary' => 600.00,    'rate_percent' => 0.00,  'deduction' => 0.00,    'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['min_salary' => 601.00,   'max_salary' => 1650.00,   'rate_percent' => 10.00, 'deduction' => 60.00,   'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['min_salary' => 1651.00,  'max_salary' => 3200.00,   'rate_percent' => 15.00, 'deduction' => 142.50,  'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['min_salary' => 3201.00,  'max_salary' => 5250.00,   'rate_percent' => 20.00, 'deduction' => 302.50,  'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['min_salary' => 5251.00,  'max_salary' => 7800.00,   'rate_percent' => 25.00, 'deduction' => 565.00,   'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['min_salary' => 7801.00,  'max_salary' => 10900.00,  'rate_percent' => 30.00, 'deduction' => 955.00,   'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['min_salary' => 10901.00, 'max_salary' => null,      'rate_percent' => 35.00, 'deduction' => 1500.00,  'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
        ]);

        // =====================================================================
        // 6. PROCUREMENT WORKFLOW, SUPPLIERS & REQUISITIONS
        // =====================================================================
        $wfId = DB::table('approval_workflows')->insertGetId([
            'module_key' => 'PROCUREMENT_PO',
            'name'       => 'Hospital Requisition to Purchase Order Chain',
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        DB::table('approval_workflow_steps')->insert([
            ['approval_workflow_id' => $wfId, 'step_order' => 1, 'role_name' => 'Department Head / Unit In-Charge', 'min_amount_threshold' => 0.00,     'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['approval_workflow_id' => $wfId, 'step_order' => 2, 'role_name' => 'Store & Inventory Verification',   'min_amount_threshold' => 0.00,     'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['approval_workflow_id' => $wfId, 'step_order' => 3, 'role_name' => 'Finance & Budget Control',         'min_amount_threshold' => 5000.00,  'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['approval_workflow_id' => $wfId, 'step_order' => 4, 'role_name' => 'Hospital Medical Director / CEO',  'min_amount_threshold' => 25000.00, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
        ]);

        $supplierId = DB::table('suppliers')->insertGetId([
            'supplier_code'   => 'SUP-2041',
            'company_name'    => 'Ethiopian Pharmaceuticals Supply Service (EPSS)',
            'category'        => 'Pharmaceuticals & Consumables',
            'tin_number'      => '0004829104',
            'contact_person'  => 'Ato Girma Tadesse',
            'phone'           => '+251-911-234567',
            'contract_ref'    => 'FW-2026-019',
            'contract_expiry' => Carbon::now()->addMonths(10)->toDateString(),
            'status'          => 'ACTIVE',
            'created_at'      => Carbon::now(),
            'updated_at'      => Carbon::now(),
        ]);

        DB::table('suppliers')->insert([
            'supplier_code'   => 'SUP-3098',
            'company_name'    => 'MedTech Biomedical Solutions PLC',
            'category'        => 'Biomedical Equipment',
            'tin_number'      => '0049182736',
            'contact_person'  => 'Eng. Kalkidan Bekele',
            'phone'           => '+251-912-887766',
            'contract_ref'    => 'AMC-2026-004',
            'contract_expiry' => Carbon::now()->addMonths(8)->toDateString(),
            'status'          => 'ACTIVE',
            'created_at'      => Carbon::now(),
            'updated_at'      => Carbon::now(),
        ]);

        DB::table('purchase_requisitions')->insert([
            [
                'req_number'          => 'PR-2026-1001',
                'department_id'       => $deptICU->id,
                'requested_by'        => 'Sr. Tigist Alemu',
                'item_summary'        => '40 Boxes Sterile Latex Gloves, 15 Packs Central Venous Catheter Kits',
                'estimated_total'     => 18500.00,
                'awarded_supplier_id' => null,
                'po_number'           => null,
                'current_step_order'  => 2,
                'status'              => 'PENDING',
                'created_at'          => Carbon::now()->subDays(2),
                'updated_at'          => Carbon::now(),
            ],
            [
                'req_number'          => 'PR-2026-1002',
                'department_id'       => $deptPharmacy->id,
                'requested_by'        => 'W/ro Selamawit Tadesse',
                'item_summary'        => '500 Bags Normal Saline 0.9% (1000mL), 200 Vials Ceftriaxone 1g',
                'estimated_total'     => 64200.00,
                'awarded_supplier_id' => $supplierId,
                'po_number'           => 'PO-2026-88412',
                'current_step_order'  => 4,
                'status'              => 'PO_ISSUED',
                'created_at'          => Carbon::now()->subDays(5),
                'updated_at'          => Carbon::now(),
            ],
        ]);

        // =====================================================================
        // 7. FIXED ASSETS WITH CODE-128 BARCODES
        // =====================================================================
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

        // =====================================================================
        // 8. FINANCE, CASHIER RECEIPTS & MEDICAL CREDIT CLAIMS
        // =====================================================================
        DB::table('finance_vouchers')->insert([
            [
                'voucher_number' => 'PV-2026-4101',
                'department_id'  => $deptBiomed->id,
                'voucher_type'   => 'SUPPLIER_SETTLEMENT',
                'payee_name'     => 'MedTech Biomedical Solutions PLC',
                'description'    => 'Preventive maintenance & oxygen sensor replacement for ICU ventilators',
                'amount'         => 24500.00,
                'voucher_date'   => Carbon::now()->subDays(3)->toDateString(),
                'status'         => 'APPROVED',
                'created_at'     => Carbon::now(),
                'updated_at'     => Carbon::now(),
            ],
            [
                'voucher_number' => 'PV-2026-4102',
                'department_id'  => $deptEmergency->id,
                'voucher_type'   => 'PETTY_CASH',
                'payee_name'     => 'Ambulance Dispatch Desk',
                'description'    => 'Emergency diesel refill for ICU referral ambulance ET-04-39210',
                'amount'         => 6800.00,
                'voucher_date'   => Carbon::now()->subDays(1)->toDateString(),
                'status'         => 'APPROVED',
                'created_at'     => Carbon::now(),
                'updated_at'     => Carbon::now(),
            ],
        ]);

        DB::table('cashier_receipts')->insert([
            [
                'receipt_number'   => 'CR-2026-70112',
                'payer_name'       => 'Ato Henok Solomon',
                'revenue_category' => 'LAB_DIAGNOSTICS',
                'payment_method'   => 'MOBILE_MONEY',
                'amount'           => 4250.00,
                'receipt_date'     => Carbon::today()->toDateString(),
                'cashier_name'     => 'Main Cashier Desk 1',
                'created_at'       => Carbon::now(),
                'updated_at'       => Carbon::now(),
            ],
            [
                'receipt_number'   => 'CR-2026-70113',
                'payer_name'       => 'W/ro Meron Kebede',
                'revenue_category' => 'INPATIENT_WARD',
                'payment_method'   => 'BANK_TRANSFER',
                'amount'           => 18900.00,
                'receipt_date'     => Carbon::today()->toDateString(),
                'cashier_name'     => 'Main Cashier Desk 1',
                'created_at'       => Carbon::now(),
                'updated_at'       => Carbon::now(),
            ],
        ]);

        DB::table('medical_credit_claims')->insert([
            [
                'claim_number'         => 'CLM-2026-301',
                'sponsor_organization' => 'Ethiopian Insurance Corporation (EIC)',
                'patient_or_batch_ref' => 'BATCH-EIC-NOV-2026 (14 Patients)',
                'claimed_amount'       => 142500.00,
                'settled_amount'       => 0.00,
                'service_date'         => Carbon::now()->subDays(10)->toDateString(),
                'due_date'             => Carbon::now()->addDays(20)->toDateString(),
                'status'               => 'SUBMITTED',
                'created_at'           => Carbon::now(),
                'updated_at'           => Carbon::now(),
            ],
            [
                'claim_number'         => 'CLM-2026-302',
                'sponsor_organization' => 'Awash Insurance S.C.',
                'patient_or_batch_ref' => 'PAT-99412 (Emergency Appendectomy)',
                'claimed_amount'       => 36400.00,
                'settled_amount'       => 20000.00,
                'service_date'         => Carbon::now()->subDays(18)->toDateString(),
                'due_date'             => Carbon::now()->addDays(12)->toDateString(),
                'status'               => 'PARTIALLY_PAID',
                'created_at'           => Carbon::now(),
                'updated_at'           => Carbon::now(),
            ],
        ]);

        // =====================================================================
        // 9. STORE & INVENTORY (SKUs + LOW STOCK ALERT + GRN/SIV MOVEMENTS)
        // =====================================================================
        $itemGlovesId = DB::table('inventory_items')->insertGetId([
            'sku'           => 'MED-GLV-75',
            'name'          => 'Sterile Latex Surgical Gloves (Size 7.5)',
            'category'      => 'Medical Consumables',
            'unit'          => 'Box',
            'stock_qty'     => 8,  // Intentionally below reorder_level (15) to trigger alert
            'reorder_level' => 15,
            'unit_cost'     => 420.00,
            'created_at'    => Carbon::now(),
            'updated_at'    => Carbon::now(),
        ]);

        $itemSalineId = DB::table('inventory_items')->insertGetId([
            'sku'           => 'PHM-NS-1000',
            'name'          => 'Normal Saline 0.9% IV Bag (1000mL)',
            'category'      => 'Medical Consumables',
            'unit'          => 'Bag',
            'stock_qty'     => 240,
            'reorder_level' => 60,
            'unit_cost'     => 85.00,
            'created_at'    => Carbon::now(),
            'updated_at'    => Carbon::now(),
        ]);

        $itemReagentId = DB::table('inventory_items')->insertGetId([
            'sku'           => 'LAB-CBC-DIL',
            'name'          => 'Mindray BC-10 CBC Diluent Reagent (20L)',
            'category'      => 'Laboratory Reagents',
            'unit'          => 'Jerrycan',
            'stock_qty'     => 3,  // Below reorder_level (5)
            'reorder_level' => 5,
            'unit_cost'     => 6500.00,
            'created_at'    => Carbon::now(),
            'updated_at'    => Carbon::now(),
        ]);

        DB::table('inventory_movements')->insert([
            [
                'reference_no'         => 'GRN-2026-5011',
                'inventory_item_id'    => $itemSalineId,
                'movement_type'        => 'STOCK_RECEIPT',
                'quantity'             => 300,
                'department_id'        => null,
                'supplier_or_receiver' => 'EPSS Dire Dawa Hub',
                'remarks'              => 'Batch #NS-26-88 verified intact',
                'recorded_by'          => 'W/ro Selamawit Tadesse',
                'created_at'           => Carbon::now()->subDays(4),
                'updated_at'           => Carbon::now(),
            ],
            [
                'reference_no'         => 'SIV-2026-2094',
                'inventory_item_id'    => $itemSalineId,
                'movement_type'        => 'DEPARTMENT_ISSUE',
                'quantity'             => 60,
                'department_id'        => $deptEmergency->id,
                'supplier_or_receiver' => 'Dr. Dawit Haile (Emergency Ward)',
                'remarks'              => 'Weekly Emergency trauma restock',
                'recorded_by'          => 'W/ro Selamawit Tadesse',
                'created_at'           => Carbon::now()->subDays(1),
                'updated_at'           => Carbon::now(),
            ],
            [
                'reference_no'         => 'SIV-2026-2095',
                'inventory_item_id'    => $itemGlovesId,
                'movement_type'        => 'DEPARTMENT_ISSUE',
                'quantity'             => 12,
                'department_id'        => $deptICU->id,
                'supplier_or_receiver' => 'Sr. Tigist Alemu (ICU)',
                'remarks'              => 'ICU sterile procedures allocation',
                'recorded_by'          => 'W/ro Selamawit Tadesse',
                'created_at'           => Carbon::now(),
                'updated_at'           => Carbon::now(),
            ],
        ]);

        // =====================================================================
        // 10. FLEET TRIP LOGS, MAINTENANCE WORK ORDERS & INCIDENTS
        // =====================================================================
        DB::table('fleet_trip_logs')->insert([
            [
                'trip_code'              => 'TRP-2026-801',
                'vehicle_plate'          => 'ET-04-39210',
                'vehicle_type'           => 'ICU Ambulance',
                'driver_name'            => 'Ato Dawit Bekele',
                'destination_or_purpose' => 'Critical Neonatal Referral Transfer to Regional Specialized Center',
                'odometer_start'         => 48120,
                'odometer_end'           => 48164,
                'fuel_liters'            => 18.5,
                'trip_date'              => Carbon::today()->toDateString(),
                'created_at'             => Carbon::now(),
                'updated_at'             => Carbon::now(),
            ],
            [
                'trip_code'              => 'TRP-2026-802',
                'vehicle_plate'          => 'ET-04-11845',
                'vehicle_type'           => 'Supply Pickup Truck',
                'driver_name'            => 'Ato Solomon Tadesse',
                'destination_or_purpose' => 'Cold-Chain Laboratory Reagent Collection from EPSS Hub',
                'odometer_start'         => 72410,
                'odometer_end'           => 72438,
                'fuel_liters'            => 0.0,
                'trip_date'              => Carbon::yesterday()->toDateString(),
                'created_at'             => Carbon::now(),
                'updated_at'             => Carbon::now(),
            ],
        ]);

        DB::table('maintenance_work_orders')->insert([
            [
                'wo_number'           => 'WO-2026-601',
                'department_id'       => $deptICU->id,
                'asset_or_location'   => 'MED-EQ-0940 (Mindray SV300 ICU Ventilator)',
                'maintenance_type'    => 'BIOMEDICAL_REPAIR',
                'priority'            => 'HIGH',
                'issue_description'   => 'Expiratory flow sensor calibration alert during pre-use self-test',
                'assigned_technician' => 'Eng. Robel Kassahun',
                'status'              => 'IN_PROGRESS',
                'created_at'          => Carbon::now()->subHours(5),
                'updated_at'          => Carbon::now(),
            ],
            [
                'wo_number'           => 'WO-2026-602',
                'department_id'       => $deptEmergency->id,
                'asset_or_location'   => 'Central Medical Oxygen Manifold Room',
                'maintenance_type'    => 'HVAC_OXYGEN_PLANT',
                'priority'            => 'CRITICAL_STAT',
                'issue_description'   => 'Secondary bank pressure regulator gauge inspection and backup switchover check',
                'assigned_technician' => 'Eng. Robel Kassahun',
                'status'              => 'OPEN',
                'created_at'          => Carbon::now()->subHours(2),
                'updated_at'          => Carbon::now(),
            ],
        ]);

        DB::table('security_incidents')->insert([
            [
                'incident_code' => 'INC-2026-901',
                'location'      => 'Main Hospital Substation & Backup Generator Bay',
                'category'      => 'POWER_UTILITY_OUTAGE',
                'severity'      => 'MODERATE',
                'description'   => '14-minute municipal grid voltage drop; ATS automatically transferred hospital load to 500kVA Perkins generator within 6 seconds.',
                'action_taken'  => 'Verified ICU/OR UPS continuity and logged generator runtime hours.',
                'reported_by'   => 'Biomedical & Assets Lead',
                'occurred_at'   => Carbon::now()->subHours(9),
                'status'        => 'CONTAINED',
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ],
        ]);

        // =====================================================================
        // 11. DOCUMENT & CORRESPONDENCE REGISTRY (LETTERS & MEMOS)
        // =====================================================================
        DB::table('hospital_correspondences')->insert([
            [
                'registry_number'     => 'IN-2026-1001',
                'external_ref_no'     => 'DDHB/QM/884/2026',
                'direction'           => 'INCOMING',
                'confidentiality'     => 'PUBLIC_ROUTINE',
                'subject'             => 'Regional Health Bureau Quarterly Clinical Quality & Infection Control Audit',
                'sender_or_recipient' => 'Dire Dawa Regional Health Bureau',
                'department_id'       => $deptAdmin->id,
                'correspondence_date' => Carbon::now()->subDays(2)->toDateString(),
                'response_due_date'   => Carbon::now()->addDays(5)->toDateString(),
                'summary_notes'       => 'Inspectors scheduled for ICU, Emergency, and Central Sterilization Unit review.',
                'attachment_path'     => null,
                'status'              => 'ACTION_REQUIRED',
                'logged_by'           => 'Hospital System Administrator',
                'created_at'          => Carbon::now(),
                'updated_at'          => Carbon::now(),
            ],
            [
                'registry_number'     => 'OUT-2026-2001',
                'external_ref_no'     => 'EGH/FIN/2026-41',
                'direction'           => 'OUTGOING',
                'confidentiality'     => 'CONFIDENTIAL',
                'subject'             => 'Submission of Q4 Corporate Medical Credit Reconciliation & Invoices',
                'sender_or_recipient' => 'Ethiopian Insurance Corporation (EIC)',
                'department_id'       => $deptAdmin->id,
                'correspondence_date' => Carbon::now()->subDays(4)->toDateString(),
                'response_due_date'   => null,
                'summary_notes'       => 'Dispatched signed patient discharge summaries and itemized billing statements.',
                'attachment_path'     => null,
                'status'              => 'RESPONDED_DISPATCHED',
                'logged_by'           => 'Chief Financial Officer',
                'created_at'          => Carbon::now(),
                'updated_at'          => Carbon::now(),
            ],
            [
                'registry_number'     => 'MEMO-2026-3001',
                'external_ref_no'     => null,
                'direction'           => 'INTERNAL_MEMO',
                'confidentiality'     => 'PUBLIC_ROUTINE',
                'subject'             => 'Mandatory Biometric Punch Verification Before Monthly Payroll Cutoff',
                'sender_or_recipient' => 'All Clinical & Administrative Department Heads',
                'department_id'       => $deptAdmin->id,
                'correspondence_date' => Carbon::today()->toDateString(),
                'response_due_date'   => Carbon::now()->addDays(3)->toDateString(),
                'summary_notes'       => 'Department heads must submit signed 24H duty call sheets to HR before the 25th of the month.',
                'attachment_path'     => null,
                'status'              => 'RECEIVED_PENDING',
                'logged_by'           => 'HR Operations Manager',
                'created_at'          => Carbon::now(),
                'updated_at'          => Carbon::now(),
            ],
        ]);

        // =====================================================================
        // 12. INITIAL COMPLIANCE AUDIT LOG ENTRY
        // =====================================================================
        ActivityAuditLog::record(
            'ROLE_SECURITY_CHANGE',
            'Hospital ERP System Initialized & Seeded',
            'Provisioned 4 RBAC user accounts (ADMIN, HR, FINANCE, BIOMEDICAL) and baseline operational records across all hospital departments.'
        );
    }
}