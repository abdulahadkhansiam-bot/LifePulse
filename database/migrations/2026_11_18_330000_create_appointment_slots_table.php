<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Member 1 (Siam) — Feature R9: Appointment slots.
 *
 * Each slot belongs to a center and has a fixed capacity. Bookings are
 * counted in current_bookings; the AppointmentService enforces capacity
 * and "no double booking" by locking the row inside a transaction.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('center_id')->constrained('blood_centers')->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('max_capacity')->default(5);
            $table->unsignedSmallInteger('current_bookings')->default(0);
            $table->boolean('is_open')->default(true);
            $table->timestamps();

            $table->unique(['center_id', 'starts_at']);
            $table->index(['center_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_slots');
    }
};
