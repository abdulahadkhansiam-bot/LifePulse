<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Feature R11: Blood Unit Allocation.
     * Hospital staff reserve blood units against requests, verify
     * collection via a secure 6-digit OTP, and auto-release uncollected
     * units after 4 hours.
     */
    public function up(): void
    {
        Schema::create('blood_unit_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blood_request_id')->constrained('blood_requests')->cascadeOnDelete();
            $table->foreignId('blood_inventory_id')->constrained('blood_inventory')->cascadeOnDelete();
            $table->foreignId('allocated_by')->constrained('users')->cascadeOnDelete(); // hospital staff

            // The unit being reserved
            $table->string('bag_serial_number', 50);
            $table->string('blood_group', 10)->index();
            $table->string('component_type', 30);
            $table->unsignedInteger('volume_ml')->default(450);

            // Allocation lifecycle
            $table->string('status', 20)->default('reserved'); // reserved, collected, released, expired
            $table->string('otp_code', 6)->nullable(); // secure 6-digit collection OTP
            $table->dateTime('otp_expires_at')->nullable();
            $table->dateTime('collected_at')->nullable();
            $table->dateTime('released_at')->nullable();
            $table->text('release_reason')->nullable(); // e.g. "auto-release: 4-hour window elapsed"

            // Auto-release: units not collected within 4 hours return to inventory
            $table->dateTime('auto_release_at'); // reserved + 4 hours

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'auto_release_at']);
            $table->index('otp_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blood_unit_allocations');
    }
};
