<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Feature R10: Clinical Donor Screening.
     * Hospital staff record donor vitals (HR, BP, temp) and enforce
     * temporary or permanent deferral dates with automated eligibility resets.
     */
    public function up(): void
    {
        Schema::create('clinical_screening_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // the donor being screened
            $table->foreignId('screened_by')->constrained('users')->cascadeOnDelete(); // hospital staff
            $table->dateTime('screening_date');

            // Vitals
            $table->unsignedSmallInteger('heart_rate')->nullable(); // bpm
            $table->unsignedSmallInteger('blood_pressure_systolic')->nullable(); // mmHg
            $table->unsignedSmallInteger('blood_pressure_diastolic')->nullable(); // mmHg
            $table->decimal('temperature_c', 4, 1)->nullable(); // celsius
            $table->decimal('hemoglobin_g_dl', 4, 1)->nullable();

            // Deferral outcome
            $table->string('deferral_type', 20)->default('none'); // none, temporary, permanent
            $table->text('deferral_reason')->nullable();
            $table->date('deferral_until')->nullable(); // for temporary deferrals
            $table->date('eligibility_reset_date')->nullable(); // automated reset date

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'deferral_type']);
            $table->index('screening_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinical_screening_records');
    }
};
