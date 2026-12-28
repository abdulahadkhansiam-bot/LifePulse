<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Feature R19: Institutional Verification
     * (Member 3 — Reehay Sabah Samama).
     */
    public function up(): void
    {
        if (! Schema::hasTable('hospital_verifications')) {
            Schema::create('hospital_verifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('hospital_profile_id')->nullable()->constrained('hospital_profiles')->nullOnDelete();
                $table->string('institution_name', 200);
                $table->string('institution_type', 40)->default('hospital'); // hospital, blood_bank, clinic, ngo
                $table->string('license_number', 100);
                $table->string('registration_authority', 150)->nullable();
                $table->date('license_expires_at')->nullable();
                $table->string('contact_person', 120);
                $table->string('contact_phone', 30);
                $table->string('official_email', 150);
                $table->string('city', 100);
                $table->string('address', 255);
                $table->string('document_path', 255)->nullable();
                $table->string('document_original_name', 255)->nullable();
                $table->string('document_mime', 100)->nullable();
                $table->unsignedInteger('document_size_kb')->nullable();
                $table->string('status', 30)->default('pending'); // pending, under_review, approved, rejected, suspended
                $table->string('verified_badge_code', 50)->nullable()->unique();
                $table->text('rejection_reason')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
                $table->index(['status', 'submitted_at']);
                $table->index('license_number');
            });
        }

        if (! Schema::hasTable('verification_logs')) {
            Schema::create('verification_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_verification_id')->constrained('hospital_verifications')->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 30)->nullable();
                $table->string('to_status', 30);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index('hospital_verification_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('verification_logs');
        Schema::dropIfExists('hospital_verifications');
    }
};
