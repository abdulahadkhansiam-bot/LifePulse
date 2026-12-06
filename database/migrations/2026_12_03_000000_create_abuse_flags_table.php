<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Feature R14: Spam and Fraud Prevention.
     * Heuristic rules engine flags suspicious duplicate patient requests
     * within 7 days and suspicious posting frequencies for admin
     * moderation.
     */
    public function up(): void
    {
        Schema::create('abuse_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // flagged user
            $table->foreignId('blood_request_id')->nullable()->constrained('blood_requests')->cascadeOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->cascadeOnDelete(); // admin

            $table->string('flag_type', 30)->index(); // duplicate_request, high_posting_frequency, suspicious_pattern
            $table->string('severity', 20)->default('warning'); // low, warning, critical
            $table->text('reason');
            $table->json('evidence')->nullable(); // heuristic details (timestamps, counts, windows)

            $table->string('status', 20)->default('open'); // open, dismissed, actioned
            $table->dateTime('reviewed_at')->nullable();
            $table->text('admin_notes')->nullable();

            $table->timestamps();

            $table->index(['status', 'flag_type']);
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('abuse_flags');
    }
};
