<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Feature R17: User Notification Center.
     */
    public function up(): void
    {
        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 40)->default('system')->index(); // outreach, expiry, eligibility, emergency, system
            $table->string('severity', 20)->default('info'); // info, warning, critical
            $table->string('title', 200);
            $table->text('message');
            $table->string('action_url', 500)->nullable();
            $table->string('action_label', 80)->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_read']);
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('in_app_enabled')->default(true);
            $table->boolean('email_enabled')->default(true);
            $table->boolean('outreach_alerts')->default(true);
            $table->boolean('expiry_alerts')->default(true);
            $table->boolean('eligibility_alerts')->default(true);
            $table->boolean('emergency_override')->default(true);
            $table->timestamps();
        });

        Schema::create('notification_delivery_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_notification_id')->nullable()->constrained('user_notifications')->nullOnDelete();
            $table->string('channel', 20); // in_app, email
            $table->string('category', 40)->default('system');
            $table->string('recipient_address', 200)->nullable();
            $table->string('subject', 255);
            $table->string('status', 30)->index(); // delivered, sent, skipped_by_preference, failed
            $table->text('error_message')->nullable();
            $table->timestamp('dispatched_at');
            $table->timestamps();

            $table->index(['user_id', 'dispatched_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_delivery_logs');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('user_notifications');
    }
};
