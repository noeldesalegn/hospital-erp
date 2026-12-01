<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Finance Expense & Payment Vouchers
        Schema::create('finance_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_number', 30)->unique();
            $table->foreignId('department_id')->constrained();
            $table->enum('voucher_type', ['PAYMENT_VOUCHER', 'PETTY_CASH', 'SUPPLIER_SETTLEMENT']);
            $table->string('payee_name');
            $table->string('description');
            $table->decimal('amount', 15, 2);
            $table->date('voucher_date');
            $table->enum('status', ['APPROVED', 'PENDING'])->default('APPROVED');
            $table->timestamps();
        });

        // 2. Cashier & Revenue Collection Receipts
        Schema::create('cashier_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 30)->unique();
            $table->string('payer_name');
            $table->enum('revenue_category', ['OPD_CONSULTATION', 'INPATIENT_WARD', 'PHARMACY_SALES', 'LAB_DIAGNOSTICS', 'OTHER_REVENUE']);
            $table->enum('payment_method', ['CASH', 'BANK_TRANSFER', 'MOBILE_MONEY', 'POS_CARD']);
            $table->decimal('amount', 15, 2);
            $table->date('receipt_date');
            $table->string('cashier_name')->default('Main Cashier');
            $table->timestamps();
        });

        // 3. Medical Credit & Corporate Insurance Claims
        Schema::create('medical_credit_claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_number', 30)->unique();
            $table->string('sponsor_organization'); // Insurance company or corporate employer
            $table->string('patient_or_batch_ref');
            $table->decimal('claimed_amount', 15, 2);
            $table->decimal('settled_amount', 15, 2)->default(0);
            $table->date('service_date');
            $table->date('due_date');
            $table->enum('status', ['SUBMITTED', 'PARTIALLY_PAID', 'SETTLED', 'DISPUTED'])->default('SUBMITTED');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_credit_claims');
        Schema::dropIfExists('cashier_receipts');
        Schema::dropIfExists('finance_vouchers');
    }
};