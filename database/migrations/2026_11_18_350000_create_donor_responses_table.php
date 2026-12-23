<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Member 1 (Siam) — Feature R4: Donor responses.
 *
 * Tracks each donor's accept/decline response when the matching service
 * reaches out for a given blood request. Also drives the auto-escalation
 * logic when units are still short.
 *
 * blood_request_id references the SHARED blood_requests table created by
 * Reehay for Feature R3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donor_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blood_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donor_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['pending', 'accepted', 'declined', 'expired'])->default('pending');
            $table->unsignedTinyInteger('rank')->default(0);
            $table->unsignedSmallInteger('distance_km')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->unique(['blood_request_id', 'donor_id']);
            $table->index(['donor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donor_responses');
    }
};
