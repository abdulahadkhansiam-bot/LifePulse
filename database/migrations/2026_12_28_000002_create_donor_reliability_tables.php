<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Feature R13: Donor Reliability Score
     * (Member 3 — Reehay Sabah Samama).
     */
    public function up(): void
    {
        if (Schema::hasTable('donor_profiles') && ! Schema::hasColumn('donor_profiles', 'reliability_score')) {
            Schema::table('donor_profiles', function (Blueprint $table) {
                $table->unsignedSmallInteger('reliability_score')->default(50);
            });
        }

        if (! Schema::hasTable('donor_reliability_events')) {
            Schema::create('donor_reliability_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('event_type', 50);
                $table->integer('score_delta');
                $table->unsignedSmallInteger('score_before');
                $table->unsignedSmallInteger('score_after');
                $table->string('source_type', 80)->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->string('reason', 255)->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
                $table->index('event_type');
            });
        }

        if (! Schema::hasTable('donor_reliability_snapshots')) {
            Schema::create('donor_reliability_snapshots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->unsignedSmallInteger('score')->default(50);
                $table->string('tier', 30)->default('developing');
                $table->unsignedInteger('total_accepted')->default(0);
                $table->unsignedInteger('total_declined')->default(0);
                $table->unsignedInteger('total_ignored')->default(0);
                $table->unsignedInteger('total_completed')->default(0);
                $table->unsignedInteger('total_cancelled')->default(0);
                $table->unsignedInteger('total_no_show')->default(0);
                $table->unsignedInteger('avg_response_minutes')->nullable();
                $table->timestamp('last_calculated_at')->nullable();
                $table->timestamps();

                $table->index('score');
                $table->index('tier');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('donor_reliability_snapshots');
        Schema::dropIfExists('donor_reliability_events');
    }
};
