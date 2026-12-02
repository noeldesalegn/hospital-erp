<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');
            $table->string('actor_role', 30);
            $table->enum('event_category', ['ATTENDANCE_OVERRIDE', 'PAYROLL_RUN', 'ROLE_SECURITY_CHANGE', 'PROCUREMENT_APPROVAL']);
            $table->string('action_title');
            $table->text('details');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_audit_logs');
    }
};