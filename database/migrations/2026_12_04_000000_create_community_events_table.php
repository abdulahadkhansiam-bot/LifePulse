<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Feature R20: Community Event Sourcing.
     * Creation of public camp events, volunteer role registration, and
     * real-time syncing of on-site collected blood units into central
     * inventory.
     */
    public function up(): void
    {
        Schema::create('community_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete(); // hospital staff / donor

            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('location', 200);
            $table->string('city', 100)->nullable();
            $table->date('event_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('capacity')->default(20); // max volunteers
            $table->string('status', 20)->default('published'); // published, completed, cancelled

            // On-site collection sync
            $table->unsignedInteger('units_collected')->default(0);
            $table->boolean('units_synced_to_inventory')->default(false);

            $table->timestamps();

            $table->index(['status', 'event_date']);
            $table->index('city');
        });

        Schema::create('event_volunteers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_event_id')->constrained('community_events')->cascadeOnDelete();
            $table->foreignId('volunteer_id')->constrained('users')->cascadeOnDelete(); // donor volunteering
            $table->string('role', 50)->default('general'); // general, intake, screening, refreshment
            $table->boolean('confirmed')->default(false);
            $table->timestamps();

            $table->unique(['community_event_id', 'volunteer_id']); // anti double-registration
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_volunteers');
        Schema::dropIfExists('community_events');
    }
};
