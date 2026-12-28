<?php

namespace Tests\Feature;

use App\Models\Member3_Reehay\DonorDonation;
use App\Models\Member3_Reehay\DonorReliabilityEvent;
use App\Models\Member3_Reehay\DonorReliabilitySnapshot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DonorReliabilityR13Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Route::has('reliability.index')) {
            Route::middleware('web')->group(base_path('routes-snippets/web.member3_reehay.php'));
            app('router')->getRoutes()->refreshNameLookups();
            app('router')->getRoutes()->refreshActionLookups();
        }
    }

    public function test_reliability_dashboard_initializes_base_score_of_50(): void
    {
        $donor = User::factory()->create(['role' => User::ROLE_DONOR]);

        $response = $this->actingAs($donor)->get('/reliability');

        $response->assertStatus(200);
        $response->assertSee('Donor Reliability Score');

        $this->assertDatabaseHas('donor_reliability_snapshots', [
            'user_id' => $donor->id,
            'score' => 50,
            'tier' => DonorReliabilitySnapshot::TIER_DEVELOPING,
        ]);
    }

    public function test_staff_can_record_events_and_sync_donor_profile(): void
    {
        $donor = User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'O+']);
        $hospital = User::factory()->create(['role' => User::ROLE_HOSPITAL]);

        DB::table('donor_profiles')->insert([
            'user_id' => $donor->id,
            'blood_group' => 'O+',
            'reliability_score' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // +10 completed donation -> 60
        $this->actingAs($hospital)->post("/reliability/donor/{$donor->id}/events", [
            'event_type' => DonorReliabilityEvent::EVENT_DONATION_COMPLETED,
            'reason' => 'Completed whole blood donation',
        ])->assertRedirect("/reliability/donor/{$donor->id}");

        $this->assertDatabaseHas('donor_reliability_snapshots', [
            'user_id' => $donor->id,
            'score' => 60,
            'total_completed' => 1,
        ]);
        $this->assertDatabaseHas('donor_profiles', [
            'user_id' => $donor->id,
            'reliability_score' => 60,
        ]);

        // -15 no-show -> 45 (watchlist)
        $this->actingAs($hospital)->post("/reliability/donor/{$donor->id}/events", [
            'event_type' => DonorReliabilityEvent::EVENT_APPOINTMENT_NO_SHOW,
            'reason' => 'Did not attend scheduled slot',
        ])->assertRedirect("/reliability/donor/{$donor->id}");

        $this->assertDatabaseHas('donor_reliability_snapshots', [
            'user_id' => $donor->id,
            'score' => 45,
            'tier' => DonorReliabilitySnapshot::TIER_WATCHLIST,
            'total_no_show' => 1,
        ]);
    }

    public function test_score_is_clamped_between_zero_and_hundred(): void
    {
        $donor = User::factory()->create(['role' => User::ROLE_DONOR]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->post("/reliability/donor/{$donor->id}/events", [
            'event_type' => DonorReliabilityEvent::EVENT_MANUAL_ADJUSTMENT,
            'score_delta' => 50,
            'reason' => 'Max boost',
        ]);
        $this->actingAs($admin)->post("/reliability/donor/{$donor->id}/events", [
            'event_type' => DonorReliabilityEvent::EVENT_MANUAL_ADJUSTMENT,
            'score_delta' => 50,
            'reason' => 'Second boost clamped to 100',
        ]);

        $this->assertEquals(100, DonorReliabilitySnapshot::where('user_id', $donor->id)->value('score'));

        $this->actingAs($admin)->post("/reliability/donor/{$donor->id}/events", [
            'event_type' => DonorReliabilityEvent::EVENT_MANUAL_ADJUSTMENT,
            'score_delta' => -50,
        ]);
        $this->actingAs($admin)->post("/reliability/donor/{$donor->id}/events", [
            'event_type' => DonorReliabilityEvent::EVENT_MANUAL_ADJUSTMENT,
            'score_delta' => -50,
        ]);
        $this->actingAs($admin)->post("/reliability/donor/{$donor->id}/events", [
            'event_type' => DonorReliabilityEvent::EVENT_MANUAL_ADJUSTMENT,
            'score_delta' => -50,
        ]);

        $this->assertEquals(0, DonorReliabilitySnapshot::where('user_id', $donor->id)->value('score'));
    }

    public function test_donor_cannot_view_other_donor_or_record_events(): void
    {
        $donorA = User::factory()->create(['role' => User::ROLE_DONOR]);
        $donorB = User::factory()->create(['role' => User::ROLE_DONOR]);

        $this->actingAs($donorA)
            ->get("/reliability/donor/{$donorB->id}")
            ->assertStatus(403);

        $this->actingAs($donorA)
            ->post("/reliability/donor/{$donorA->id}/events", [
                'event_type' => DonorReliabilityEvent::EVENT_DONATION_COMPLETED,
            ])
            ->assertStatus(403);
    }

    public function test_recalculate_from_history_counts_verified_donations(): void
    {
        $donor = User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'A-']);

        DonorDonation::create([
            'user_id' => $donor->id,
            'donation_date' => now()->subDays(10)->toDateString(),
            'blood_group' => 'A-',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'center_name' => 'Square Hospital',
            'status' => DonorDonation::STATUS_VERIFIED,
        ]);
        DonorDonation::create([
            'user_id' => $donor->id,
            'donation_date' => now()->subDays(5)->toDateString(),
            'blood_group' => 'A-',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'center_name' => 'Square Hospital',
            'status' => DonorDonation::STATUS_VERIFIED,
        ]);

        $this->actingAs($donor)
            ->post("/reliability/donor/{$donor->id}/recalculate")
            ->assertRedirect('/reliability');

        // 50 base + (2 * 10) = 70 (reliable)
        $this->assertDatabaseHas('donor_reliability_snapshots', [
            'user_id' => $donor->id,
            'score' => 70,
            'tier' => DonorReliabilitySnapshot::TIER_RELIABLE,
            'total_completed' => 2,
        ]);
    }
}
