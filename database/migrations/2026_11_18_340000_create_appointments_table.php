<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Member 1 (Siam) — Feature R9: Appointments.
 *
 * Status transitions enforced by AppointmentService:
 *   scheduled -> completed / cancelled / rescheduled / no_show
 *
 * blood_request_id is nullable so donors can book a general donation
 * appointment without it being tied to a specific request.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('center_id')->constrained('blood_centers')->cascadeOnDelete();
            $table->foreignId('slot_id')->constrained('appointment_slots')->cascadeOnDelete();
            $table->foreignId('blood_request_id')
                  ->nullable()
                  ->constrained('blood_requests')
                  ->nullOnDelete();
            $table->enum('status', ['scheduled', 'completed', 'cancelled', 'rescheduled', 'no_show'])
                  ->default('scheduled');
            $table->text('notes')->nullable();
            $table->timestamp('rescheduled_at')->nullable();
            $table->foreignId('previous_slot_id')
                  ->nullable()
                  ->constrained('appointment_slots')
                  ->nullOnDelete();
            $table->timestamps();

            $table->index(['donor_id', 'status']);
            $table->index(['slot_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
