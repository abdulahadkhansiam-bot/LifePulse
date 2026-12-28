<?php

namespace Tests\Feature;

use App\Models\Member1_Rifaat\DonorProfile;
use App\Models\Member1_Rifaat\HospitalProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProximitySearchR15Test extends TestCase
{
    use RefreshDatabase;

    public function test_nearby_search_page_renders(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_DONOR]);

        $this->actingAs($user)
            ->get('/search/nearby')
            ->assertStatus(200)
            ->assertSee('Coordinate Proximity Search');
    }

    public function test_haversine_search_sorts_by_distance_and_excludes_out_of_radius(): void
    {
        $requester = User::factory()->create(['role' => User::ROLE_REQUESTER]);

        // Search origin: Dhaka Medical College (23.7258, 90.3976)
        // Donor 1: Shahbagh (~1.46 km away)
        $nearDonor = User::factory()->create(['name' => 'Near Shahbagh Donor', 'role' => User::ROLE_DONOR, 'blood_group' => 'O+', 'status' => 'active']);
        DonorProfile::create([
            'user_id' => $nearDonor->id,
            'blood_group' => 'O+',
            'latitude' => 23.7389,
            'longitude' => 90.3958,
            'city' => 'Shahbagh',
            'is_eligible' => true,
            'eligibility_status' => DonorProfile::STATUS_ELIGIBLE,
        ]);

        // Donor 2: Identical coordinates edge case (0.00 km, tests ACOS domain clamp)
        $exactDonor = User::factory()->create(['name' => 'Same Spot Donor', 'role' => User::ROLE_DONOR, 'blood_group' => 'O+', 'status' => 'active']);
        DonorProfile::create([
            'user_id' => $exactDonor->id,
            'blood_group' => 'O+',
            'latitude' => 23.7258,
            'longitude' => 90.3976,
            'city' => 'Bakshibazar',
            'is_eligible' => true,
            'eligibility_status' => DonorProfile::STATUS_ELIGIBLE,
        ]);

        // Donor 3: Chittagong (~215 km away - must be excluded at 10 km radius)
        $farDonor = User::factory()->create(['name' => 'Far Chittagong Donor', 'role' => User::ROLE_DONOR, 'blood_group' => 'O+', 'status' => 'active']);
        DonorProfile::create([
            'user_id' => $farDonor->id,
            'blood_group' => 'O+',
            'latitude' => 22.3569,
            'longitude' => 91.7832,
            'city' => 'Chittagong',
            'is_eligible' => true,
            'eligibility_status' => DonorProfile::STATUS_ELIGIBLE,
        ]);

        // Hospital within radius
        HospitalProfile::create([
            'hospital_name' => 'Square Hospital Bank',
            'city' => 'Panthapath',
            'latitude' => 23.7529,
            'longitude' => 90.3816,
            'available_blood_groups' => ['O+', 'A+'],
        ]);

        $response = $this->actingAs($requester)->get('/search/nearby?latitude=23.7258&longitude=90.3976&radius_km=10&blood_group=O%2B');

        $response->assertStatus(200);
        $response->assertSee('Same Spot Donor');
        $response->assertSee('Near Shahbagh Donor');
        $response->assertSee('Square Hospital Bank');
        $response->assertDontSee('Far Chittagong Donor');
        $response->assertSeeInOrder(['Same Spot Donor', 'Near Shahbagh Donor']);
    }

    public function test_eligible_only_and_blood_group_filters_work_properly(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_REQUESTER]);

        $eligible = User::factory()->create(['name' => 'Eligible A+ Donor', 'role' => User::ROLE_DONOR, 'blood_group' => 'A+', 'status' => 'active']);
        DonorProfile::create([
            'user_id' => $eligible->id,
            'blood_group' => 'A+',
            'latitude' => 23.7300,
            'longitude' => 90.3950,
            'is_eligible' => true,
            'eligibility_status' => DonorProfile::STATUS_ELIGIBLE,
        ]);

        $deferred = User::factory()->create(['name' => 'Deferred A+ Donor', 'role' => User::ROLE_DONOR, 'blood_group' => 'A+', 'status' => 'active']);
        DonorProfile::create([
            'user_id' => $deferred->id,
            'blood_group' => 'A+',
            'latitude' => 23.7300,
            'longitude' => 90.3950,
            'is_eligible' => false,
            'eligibility_status' => DonorProfile::STATUS_TEMPORARILY_DEFERRED,
        ]);

        $response = $this->actingAs($user)->get('/search/nearby?latitude=23.7258&longitude=90.3976&radius_km=10&target=donors&blood_group=A%2B&eligible_only=1');

        $response->assertStatus(200);
        $response->assertSee('Eligible A+ Donor');
        $response->assertDontSee('Deferred A+ Donor');
    }

    public function test_user_can_save_coordinates_and_invalid_coordinates_are_rejected(): void
    {
        $donor = User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'B+']);

        $this->actingAs($donor)->post('/search/nearby/location', [
            'latitude' => 23.7500,
            'longitude' => 90.3900,
            'city' => 'Dhaka',
        ])->assertRedirect();

        $this->assertDatabaseHas('donor_profiles', [
            'user_id' => $donor->id,
            'city' => 'Dhaka',
        ]);

        $this->actingAs($donor)->get('/search/nearby?latitude=120&longitude=250')
            ->assertSessionHasErrors(['latitude', 'longitude']);
    }

    public function test_sample_locations_can_be_seeded(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_DONOR]);

        $this->actingAs($user)->post('/search/nearby/seed')
            ->assertRedirect('/search/nearby');

        $this->assertDatabaseHas('hospital_profiles', [
            'hospital_name' => 'Dhaka Medical College Blood Bank',
        ]);
    }
}
