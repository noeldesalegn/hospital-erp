<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hospital_correspondences', function (Blueprint $table) {
            $table->id();
            $table->string('registry_number', 40)->unique(); // e.g., IN-2026-1042 or OUT-2026-2019
            $table->string('external_ref_no', 100)->nullable(); // Sender's reference number
            $table->enum('direction', ['INCOMING', 'OUTGOING', 'INTERNAL_MEMO']);
            $table->enum('confidentiality', ['PUBLIC_ROUTINE', 'CONFIDENTIAL', 'STRICTLY_CONFIDENTIAL'])->default('PUBLIC_ROUTINE');
            $table->string('subject');
            $table->string('sender_or_recipient'); // External institution or internal sender
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->date('correspondence_date');
            $table->date('response_due_date')->nullable();
            $table->text('summary_notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->enum('status', ['RECEIVED_PENDING', 'ACTION_REQUIRED', 'RESPONDED_DISPATCHED', 'ARCHIVED'])->default('RECEIVED_PENDING');
            $table->string('logged_by')->default('Registry Clerk');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hospital_correspondences');
    }
};