<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Hospital Departments
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->decimal('annual_budget', 15, 2)->default(0);
            $table->decimal('spent_budget', 15, 2)->default(0);
            $table->timestamps();
        });

        // 2. Employees (HRM + Shift Mode + Partial Onboarding Status)
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('emp_code', 30)->unique();
            $table->string('biometric_pin', 30)->unique()->comment('PIN on ZKTeco machine');
            $table->string('full_name');
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->string('job_title');
            $table->string('employment_type')->default('Permanent');
            $table->enum('shift_mode', ['FIXED', 'ROTATING', 'DUTY_24H', 'FLEXIBLE_SPLIT'])->default('FIXED');
            $table->decimal('base_salary', 12, 2);
            $table->date('hire_date');
            $table->date('onboarding_docs_due_date')->nullable();
            $table->string('previous_employer_name')->nullable();
            $table->integer('previous_service_years')->default(0);
            $table->enum('dossier_status', ['COMPLETE', 'PARTIAL_GRACE_PERIOD', 'MISSING_CRITICAL'])->default('PARTIAL_GRACE_PERIOD');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. Employee Personnel Dossier (Historical Docs + Onboarding Docs)
        Schema::create('employee_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->enum('category', ['PREVIOUS_EMPLOYMENT', 'ONBOARDING_MANDATORY', 'CERTIFICATION_LICENSE']);
            $table->string('document_type', 60);
            $table->string('title');
            $table->string('file_path')->nullable();
            $table->enum('status', ['VERIFIED', 'PARTIAL_PENDING_ORIGINAL', 'MISSING', 'EXPIRED', 'WAIVED'])->default('MISSING');
            $table->boolean('is_mandatory')->default(true);
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->date('due_date')->nullable();
            $table->text('hr_remarks')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamps();
        });

        // 4. Biometric Fingerprint Machines (ZKTeco / Multi-brand)
        Schema::create('biometric_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('brand')->default('ZKTeco');
            $table->enum('protocol', ['LAN_SOCKET', 'ADMS_PUSH', 'USB_DAT'])->default('LAN_SOCKET');
            $table->string('ip_address', 45)->nullable();
            $table->integer('port')->default(4370);
            $table->string('serial_number')->unique();
            $table->string('location')->nullable();
            $table->boolean('is_online')->default(false);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        // 5. Unified Attendance Logs (Biometric + USB .dat + HR Manual Entries)
        Schema::create('attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('biometric_device_id')->nullable()->constrained('biometric_devices')->nullOnDelete();
            $table->dateTime('punch_time');
            $table->dateTime('check_out_time')->nullable();
            $table->tinyInteger('punch_state')->default(0);
            $table->enum('source', ['BIOMETRIC_LAN', 'ADMS_PUSH', 'USB_DAT', 'HR_MANUAL_ENTRY'])->default('BIOMETRIC_LAN');
            $table->string('shift_type', 40)->default('REGULAR_8H');
            $table->decimal('worked_hours', 5, 2)->default(8.00);
            $table->decimal('overtime_hours', 5, 2)->default(0.00);
            $table->boolean('is_manual_override')->default(false);
            $table->string('manual_reason', 60)->nullable();
            $table->text('manual_remarks')->nullable();
            $table->unsignedBigInteger('entered_by')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'punch_time']);
        });

        // 6. Configurable Payroll Tax Brackets
        Schema::create('payroll_tax_brackets', function (Blueprint $table) {
            $table->id();
            $table->decimal('min_salary', 12, 2);
            $table->decimal('max_salary', 12, 2)->nullable();
            $table->decimal('rate_percent', 5, 2);
            $table->decimal('deduction', 12, 2)->default(0);
            $table->timestamps();
        });

        // 7. Dynamic Approval Workflows & Steps
        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->string('module_key')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('approval_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_workflow_id')->constrained()->cascadeOnDelete();
            $table->integer('step_order');
            $table->string('role_name');
            $table->decimal('min_amount_threshold', 15, 2)->default(0);
            $table->timestamps();
        });

        // 8. Procurement Requisitions
        Schema::create('purchase_requisitions', function (Blueprint $table) {
            $table->id();
            $table->string('req_number', 30)->unique();
            $table->foreignId('department_id')->constrained();
            $table->string('requested_by');
            $table->string('item_summary');
            $table->decimal('estimated_total', 15, 2);
            $table->integer('current_step_order')->default(1);
            $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED', 'PO_ISSUED'])->default('PENDING');
            $table->timestamps();
        });

        // 9. Inventory Items
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->string('name');
            $table->string('category');
            $table->string('unit', 20)->default('Box');
            $table->integer('stock_qty')->default(0);
            $table->integer('reorder_level')->default(10);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->timestamps();
        });

        // 10. Fixed Assets (Straight-Line & Declining Balance + Code-128 Barcode)
        Schema::create('fixed_assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_tag', 40)->unique();
            $table->string('barcode_value', 60)->unique();
            $table->string('name');
            $table->string('category');
            $table->foreignId('department_id')->constrained();
            $table->date('purchase_date');
            $table->decimal('purchase_cost', 15, 2);
            $table->decimal('salvage_value', 15, 2)->default(0);
            $table->integer('useful_life_years')->default(5);
            $table->enum('depreciation_method', ['STRAIGHT_LINE', 'DECLINING_BALANCE'])->default('STRAIGHT_LINE');
            $table->enum('condition_status', ['OPERATIONAL', 'UNDER_MAINTENANCE', 'DISPOSED'])->default('OPERATIONAL');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixed_assets');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('purchase_requisitions');
        Schema::dropIfExists('approval_workflow_steps');
        Schema::dropIfExists('approval_workflows');
        Schema::dropIfExists('payroll_tax_brackets');
        Schema::dropIfExists('attendance_logs');
        Schema::dropIfExists('biometric_devices');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('departments');
    }
};