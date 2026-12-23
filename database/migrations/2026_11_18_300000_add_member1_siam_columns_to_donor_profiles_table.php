<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Member 1 (Siam) — adds the columns Feature R4 (Donor Matching) needs
 * to the SHARED `donor_profiles` table created by Rifaat for
 * Feature R1.
 *
 * Member 1's migration already created: user_id, gender, date_of_birth,
 * age, weight_kg, blood_group, last_donation_date, last_donation_type,
 * has_recent_tattoo, has_recent_surgery, has_fever_infection,
 * has_chronic_illness, is_pregnant_or_breastfeeding, hemoglobin_g_dl,
 * is_eligible, eligibility_status, next_eligible_date,
 * ineligibility_reasons, last_evaluated_at.
 *
 * Member 1 adds: latitude, longitude, address_line, reliability_score,
 * is_available — used by the Haversine distance ranking + reliability
 * weighting in DonorMatchingService.
 *
 * The team's table is left intact; we only append columns. Idempotent
 * (uses hasColumn checks) so re-running migrations is safe.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donor_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('donor_profiles', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('next_eligible_date');
            }
            if (! Schema::hasColumn('donor_profiles', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
            if (! Schema::hasColumn('donor_profiles', 'address_line')) {
                $table->string('address_line', 255)->nullable()->after('longitude');
            }
            if (! Schema::hasColumn('donor_profiles', 'reliability_score')) {
                $table->unsignedSmallInteger('reliability_score')->default(50)->after('address_line');
            }
            if (! Schema::hasColumn('donor_profiles', 'is_available')) {
                $table->boolean('is_available')->default(true)->after('reliability_score');
            }
        });

        // Composite index for the matching engine's most common filter.
        // Wrapped in a try-catch since some MySQL versions dislike creating
        // an index that already exists.
        try {
            Schema::table('donor_profiles', function (Blueprint $table) {
                $table->index(['blood_group', 'is_available'], 'donor_profiles_group_avail_idx');
            });
        } catch (\Throwable $e) {
            // Index already exists - ignore.
        }
    }

    public function down(): void
    {
        Schema::table('donor_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('donor_profiles', 'is_available')) {
                $table->dropColumn('is_available');
            }
            if (Schema::hasColumn('donor_profiles', 'reliability_score')) {
                $table->dropColumn('reliability_score');
            }
            if (Schema::hasColumn('donor_profiles', 'address_line')) {
                $table->dropColumn('address_line');
            }
            if (Schema::hasColumn('donor_profiles', 'longitude')) {
                $table->dropColumn('longitude');
            }
            if (Schema::hasColumn('donor_profiles', 'latitude')) {
                $table->dropColumn('latitude');
            }
        });
    }
};
