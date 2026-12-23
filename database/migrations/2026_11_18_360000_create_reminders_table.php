<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Member 1 (Siam) — Feature R12: Reminders.
 *
 * Two reminder types:
 *   - eligible_again : scheduled when a donor's next_eligible_date arrives
 *   - appointment    : scheduled 24h before an appointment slot starts_at
 *
 * The SendReminders Artisan command (scheduled every minute) is self-healing
 * - it scans for missing reminders before sending due ones, so a missed cron
 * tick recovers automatically.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', ['eligible_again', 'appointment'])->default('eligible_again');
            $table->string('title');
            $table->text('body')->nullable();
            $table->dateTime('scheduled_at');
            $table->dateTime('sent_at')->nullable();
            $table->enum('status', ['pending', 'sent', 'failed', 'cancelled'])->default('pending');
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['status', 'scheduled_at']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
