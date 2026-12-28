<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Feature R5: Batch Outreach Management.
     */
    public function up(): void
    {
        Schema::create('outreach_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blood_request_id')->constrained('blood_requests')->cascadeOnDelete();
            $table->foreignId('initiated_by')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('batch_number')->default(1);
            $table->unsignedInteger('batch_size')->default(5);
            $table->unsignedInteger('timeout_minutes')->default(15);
            $table->string('status', 30)->default('dispatched')->index(); // dispatched, completed, timed_out, exhausted, cancelled
            $table->string('priority_strategy', 40)->default('exact_then_compatible');
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('escalated_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['blood_request_id', 'batch_number']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('outreach_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outreach_batch_id')->constrained('outreach_batches')->cascadeOnDelete();
            $table->foreignId('blood_request_id')->constrained('blood_requests')->cascadeOnDelete();
            $table->foreignId('donor_id')->constrained('users')->cascadeOnDelete();
            $table->string('action_token', 80)->unique();
            $table->unsignedInteger('priority_rank')->default(1);
            $table->string('match_type', 30)->default('exact'); // exact, compatible
            $table->string('status', 25)->default('pending')->index(); // pending, accepted, declined, expired
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->string('decline_reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['outreach_batch_id', 'donor_id']);
            $table->index(['blood_request_id', 'donor_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outreach_responses');
        Schema::dropIfExists('outreach_batches');
    }
};
