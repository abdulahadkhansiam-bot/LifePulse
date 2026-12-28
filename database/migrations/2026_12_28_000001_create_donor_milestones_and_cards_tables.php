<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Feature R2: Milestone & Card Generation
     * (Member 3 — Reehay Sabah Samama).
     */
    public function up(): void
    {
        if (! Schema::hasTable('donor_donations')) {
            Schema::create('donor_donations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('blood_request_id')->nullable()->constrained('blood_requests')->nullOnDelete();
                $table->date('donation_date');
                $table->string('blood_group', 5);
                $table->string('component_type', 30)->default('whole_blood');
                $table->unsignedSmallInteger('volume_ml')->default(450);
                $table->string('center_name', 200);
                $table->string('status', 20)->default('pending'); // pending, verified, rejected
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
                $table->index(['user_id', 'donation_date']);
            });
        }

        if (! Schema::hasTable('donor_milestones')) {
            Schema::create('donor_milestones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('tier_key', 40);
                $table->string('tier_name', 80);
                $table->string('badge_icon', 20)->default('🩸');
                $table->string('badge_color', 30)->default('rose');
                $table->unsignedInteger('donations_required');
                $table->unsignedInteger('donations_at_unlock');
                $table->timestamp('achieved_at');
                $table->timestamps();

                $table->unique(['user_id', 'tier_key']);
                $table->index('user_id');
            });
        }

        if (! Schema::hasTable('donor_cards')) {
            Schema::create('donor_cards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('card_number', 40)->unique();
                $table->string('verification_token', 64)->unique();
                $table->string('blood_group', 5)->nullable();
                $table->unsignedInteger('total_donations')->default(0);
                $table->string('current_tier', 80)->default('New Donor');
                $table->timestamp('issued_at');
                $table->timestamp('expires_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['user_id', 'is_active']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('donor_cards');
        Schema::dropIfExists('donor_milestones');
        Schema::dropIfExists('donor_donations');
    }
};
