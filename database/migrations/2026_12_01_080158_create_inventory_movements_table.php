<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 30)->unique();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->enum('movement_type', ['STOCK_RECEIPT', 'DEPARTMENT_ISSUE', 'ADJUSTMENT']);
            $table->integer('quantity');
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('supplier_or_receiver');
            $table->string('remarks')->nullable();
            $table->string('recorded_by')->default('Store Keeper');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};