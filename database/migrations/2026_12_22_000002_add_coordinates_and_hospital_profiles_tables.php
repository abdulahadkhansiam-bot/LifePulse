<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Feature R15: Coordinate Proximity Search.
     */
    public function up(): void
    {
        Schema::table('donor_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('donor_profiles', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('blood_group');
            }
            if (! Schema::hasColumn('donor_profiles', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
            if (! Schema::hasColumn('donor_profiles', 'city')) {
                $table->string('city', 100)->nullable()->after('longitude');
            }
        });

        try {
            Schema::table('donor_profiles', function (Blueprint $table) {
                $table->index(['latitude', 'longitude'], 'donor_profiles_lat_lng_idx');
            });
        } catch (\Throwable $e) {
            // Index already exists - ignore.
        }

        if (! Schema::hasTable('hospital_profiles')) {
            Schema::create('hospital_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('hospital_name', 200);
                $table->string('license_number', 80)->nullable();
                $table->string('phone', 25)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('city', 100)->nullable();
                $table->string('address', 255)->nullable();
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->json('available_blood_groups')->nullable();
                $table->boolean('is_verified')->default(true);
                $table->boolean('is_24_7')->default(true);
                $table->timestamps();

                $table->index(['latitude', 'longitude']);
                $table->index('city');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hospital_profiles');

        try {
            Schema::table('donor_profiles', function (Blueprint $table) {
                $table->dropIndex('donor_profiles_lat_lng_idx');
            });
        } catch (\Throwable $e) {
            // Ignore missing index on rollback.
        }

        Schema::table('donor_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('donor_profiles', 'city')) {
                $table->dropColumn('city');
            }
        });
    }
};
