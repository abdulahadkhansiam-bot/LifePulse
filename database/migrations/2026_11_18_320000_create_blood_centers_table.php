<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Member 1 (Siam) — blood_centers table.
 *
 * Optional reference table for hospital / blood-bank locations. Member 1's
 * code falls back gracefully to the `hospital_name` string stored on
 * blood_requests / blood_inventory when no BloodCenter row exists, so this
 * table is NOT strictly required for the matching engine to work — but
 * having it lets admins maintain a canonical list of centers with lat/lng.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blood_centers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 16)->unique();
            $table->string('address_line');
            $table->string('city', 80);
            $table->string('state', 80)->nullable();
            $table->string('postal_code', 12)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('contact_phone', 20)->nullable();
            $table->string('contact_email')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_centers');
    }
};
