<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('employee_clearances', function (Blueprint $table) {
            $table->id();
            $table->string('clearance_no')->unique(); // e.g. CLR-2026-0001
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->enum('separation_type', ['RESIGNATION', 'TERMINATION', 'END_OF_CONTRACT', 'RETIREMENT']);
            $table->date('last_working_day');
            $table->text('reason_notes')->nullable();

            // Department Sign-Offs (CLEARED, PENDING, HOLD)
            $table->string('dept_head_status')->default('CLEARED');
            $table->string('dept_head_remarks')->nullable();

            $table->string('store_inventory_status')->default('CLEARED');
            $table->string('store_inventory_remarks')->nullable();

            $table->string('STORE_MANAGER_it_status')->default('CLEARED');
            $table->string('STORE_MANAGER_it_remarks')->nullable();

            $table->string('finance_status')->default('CLEARED');
            $table->string('finance_remarks')->nullable();

            $table->string('hr_status')->default('CLEARED');
            $table->string('hr_remarks')->nullable();

            // Final Settlement & Lock
            $table->decimal('unpaid_salary_days', 5, 1)->default(0);
            $table->decimal('unused_leave_days', 5, 1)->default(0);
            $table->decimal('deductions_etb', 12, 2)->default(0);
            $table->boolean('is_finalized')->default(false);
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_clearances');
    }
};
