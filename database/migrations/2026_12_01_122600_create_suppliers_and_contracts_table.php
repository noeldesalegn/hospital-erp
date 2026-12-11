<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('supplier_code', 30)->unique();
            $table->string('company_name');
            $table->string('category'); // Pharmaceuticals, STORE_MANAGER Equipment, General Supplies, IT
            $table->string('tin_number', 50)->nullable();
            $table->string('contact_person');
            $table->string('phone', 40);
            $table->string('contract_ref')->nullable();
            $table->date('contract_expiry')->nullable();
            $table->enum('status', ['ACTIVE', 'BLACKLISTED', 'EXPIRED_CONTRACT'])->default('ACTIVE');
            $table->timestamps();
        });

        // Optional link on purchase_requisitions when a PO is awarded to a supplier
        Schema::table('purchase_requisitions', function (Blueprint $table) {
            $table->foreignId('awarded_supplier_id')->nullable()->after('estimated_total')->constrained('suppliers')->nullOnDelete();
            $table->string('po_number', 30)->nullable()->after('awarded_supplier_id');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_requisitions', function (Blueprint $table) {
            $table->dropForeign(['awarded_supplier_id']);
            $table->dropColumn(['awarded_supplier_id', 'po_number']);
        });
        Schema::dropIfExists('suppliers');
    }
};