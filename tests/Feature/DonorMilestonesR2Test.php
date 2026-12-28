<?php

namespace Tests\Feature;

use App\Models\Member3_Reehay\DonorCard;
use App\Models\Member3_Reehay\DonorDonation;
use App\Models\Member3_Reehay\DonorMilestone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DonorMilestonesR2Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Route::has('milestones.index')) {
            Route::middleware('web')->group(base_path('routes-snippets/web.member3_reehay.php'));
            app('router')->getRoutes()->refreshNameLookups();
            app('router')->getRoutes()->refreshActionLookups();
        }
    }

    public function test_milestones_dashboard_renders_for_donor(): void
    {
        $donor = User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'O+']);

        $response = $this->actingAs($donor)->get('/milestones');

        $response->assertStatus(200);
        $response->assertSee('Milestones');
        $response->assertSee('First Drop');
    }

    public function test_donor_self_logged_donation_starts_as_pending(): void
    {
        $donor = User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'A+']);

        $response = $this->actingAs($donor)->post('/milestones/donations', [
            'donation_date' => now()->subDays(2)->toDateString(),
            'blood_group' => 'A+',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'center_name' => 'Dhaka Medical College',
        ]);

        $response->assertRedirect('/milestones');
        $this->assertDatabaseHas('donor_donations', [
            'user_id' => $donor->id,
            'status' => DonorDonation::STATUS_PENDING,
        ]);
        $this->assertDatabaseCount('donor_milestones', 0);
    }

    public function test_hospital_verification_unlocks_milestones_idempotently(): void
    {
        $donor = User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'B+']);
        $hospital = User::factory()->create(['role' => User::ROLE_HOSPITAL]);

        $donation = DonorDonation::create([
            'user_id' => $donor->id,
            'donation_date' => now()->subDays(5)->toDateString(),
            'blood_group' => 'B+',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'center_name' => 'DMCH Blood Bank',
            'status' => DonorDonation::STATUS_PENDING,
        ]);

        $this->actingAs($hospital)
            ->post("/milestones/donations/{$donation->id}/verify")
            ->assertRedirect('/milestones');

        $this->assertDatabaseHas('donor_donations', [
            'id' => $donation->id,
            'status' => DonorDonation::STATUS_VERIFIED,
            'verified_by' => $hospital->id,
        ]);
        $this->assertDatabaseHas('donor_milestones', [
            'user_id' => $donor->id,
            'tier_key' => 'first_drop',
        ]);

        // Add 2 more verified donations to unlock Bronze Lifesaver (3 total)
        for ($i = 0; $i < 2; $i++) {
            $this->actingAs($hospital)->post('/milestones/donations', [
                'donor_id' => $donor->id,
                'donation_date' => now()->subDays(10 + $i)->toDateString(),
                'blood_group' => 'B+',
                'component_type' => 'whole_blood',
                'volume_ml' => 450,
                'center_name' => 'DMCH Blood Bank',
            ])->assertRedirect('/milestones');
        }

        $this->assertDatabaseHas('donor_milestones', [
            'user_id' => $donor->id,
            'tier_key' => 'bronze',
        ]);
        $this->assertEquals(2, DonorMilestone::where('user_id', $donor->id)->count());
    }

    public function test_regular_donor_cannot_verify_donations(): void
    {
        $donor = User::factory()->create(['role' => User::ROLE_DONOR]);
        $donation = DonorDonation::create([
            'user_id' => $donor->id,
            'donation_date' => now()->subDay()->toDateString(),
            'blood_group' => 'O-',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'center_name' => 'Red Crescent',
            'status' => DonorDonation::STATUS_PENDING,
        ]);

        $this->actingAs($donor)
            ->post("/milestones/donations/{$donation->id}/verify")
            ->assertStatus(403);
    }

    public function test_donor_can_generate_download_and_publicly_verify_card(): void
    {
        $donor = User::factory()->create([
            'name' => 'Alice <Hero>',
            'role' => User::ROLE_DONOR,
            'blood_group' => 'AB+',
        ]);

        $this->actingAs($donor)
            ->post('/milestones/cards/generate')
            ->assertRedirect();

        $card = DonorCard::where('user_id', $donor->id)->firstOrFail();
        $this->assertTrue($card->is_active);

        $svgResponse = $this->actingAs($donor)->get("/milestones/cards/{$card->id}/download");
        $svgResponse->assertStatus(200);
        $svgResponse->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8');
        $svgResponse->assertSee('Alice &lt;Hero&gt;', false);
        $svgResponse->assertDontSee('<Hero>', false);

        // Public verification works without authentication
        auth()->logout();
        $this->get("/milestones/verify/{$card->verification_token}")
            ->assertStatus(200)
            ->assertSee('Verified LifePulse Donor Card')
            ->assertSee($card->card_number);

        $this->get('/milestones/verify/nonexistent-token')
            ->assertStatus(200)
            ->assertSee('Invalid Verification Token');
    }

    public function test_generating_new_card_deactivates_previous_card(): void
    {
        $donor = User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'O+']);

        $this->actingAs($donor)->post('/milestones/cards/generate');
        $first = DonorCard::where('user_id', $donor->id)->firstOrFail();

        $this->actingAs($donor)->post('/milestones/cards/generate');
        $first->refresh();

        $this->assertFalse($first->is_active);
        $this->assertEquals(1, DonorCard::where('user_id', $donor->id)->where('is_active', true)->count());
    }
}
