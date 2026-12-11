<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ambulance & Hospital Fleet Trip Logs
        Schema::create('fleet_trip_logs', function (Blueprint $table) {
            $table->id();
            $table->string('trip_code', 30)->unique();
            $table->string('vehicle_plate', 30);
            $table->string('vehicle_type', 60)->default('Ambulance');
            $table->string('driver_name');
            $table->string('destination_or_purpose');
            $table->integer('odometer_start');
            $table->integer('odometer_end');
            $table->decimal('fuel_liters', 8, 2)->default(0);
            $table->date('trip_date');
            $table->timestamps();
        });

        // 2. STORE_MANAGER & Facility Maintenance Work Orders
        Schema::create('maintenance_work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('wo_number', 30)->unique();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('asset_or_location');
            $table->enum('maintenance_type', ['STORE_MANAGER_REPAIR', 'PREVENTIVE_PM', 'ELECTRICAL_PLUMBING', 'HVAC_OXYGEN_PLANT', 'IT_NETWORK']);
            $table->enum('priority', ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL_STAT'])->default('MEDIUM');
            $table->text('issue_description');
            $table->string('assigned_technician')->nullable();
            $table->enum('status', ['OPEN', 'IN_PROGRESS', 'RESOLVED'])->default('OPEN');
            $table->timestamps();
        });

        // 3. Security, Safety & Facility Incident Reports
        Schema::create('security_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('incident_code', 30)->unique();
            $table->string('location');
            $table->enum('category', ['SECURITY_BREACH', 'CLINICAL_EQUIPMENT_FAILURE', 'POWER_UTILITY_OUTAGE', 'SANITATION_SPILL', 'FIRE_SAFETY']);
            $table->enum('severity', ['MINOR', 'MODERATE', 'MAJOR', 'CRITICAL'])->default('MODERATE');
            $table->text('description');
            $table->string('action_taken')->nullable();
            $table->string('reported_by');
            $table->dateTime('occurred_at');
            $table->enum('status', ['INVESTIGATING', 'CONTAINED', 'CLOSED'])->default('INVESTIGATING');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_incidents');
        Schema::dropIfExists('maintenance_work_orders');
        Schema::dropIfExists('fleet_trip_logs');
    }
};