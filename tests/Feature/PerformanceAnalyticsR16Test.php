<?php

namespace Tests\Feature;

use App\Models\Member1_Rifaat\BloodInventory;
use App\Models\Member4_Mashud\BloodRequest as MashudBloodRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerformanceAnalyticsR16Test extends TestCase
{
    use RefreshDatabase;

    public function test_analytics_index_renders_for_hospital_staff(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);

        $response = $this->actingAs($user)->get('/analytics');

        $response->assertStatus(200);
        $response->assertSee('Performance Analytics', false);
    }

    public function test_donor_cannot_access_analytics(): void
    {
        $user = User::factory()->create(['role' => 'donor']);

        $response = $this->actingAs($user)->get('/analytics');

        $response->assertStatus(403);
    }

    public function test_analytics_shows_demand_and_supply_by_blood_group(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);

        // Create some requests
        MashudBloodRequest::create([
            'user_id' => User::factory()->create()->id,
            'patient_name' => 'Patient 1',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'units_needed' => 2,
            'units_fulfilled' => 0,
            'hospital_name' => 'Central Hospital',
            'city' => 'Dhaka',
            'urgency' => 'normal',
            'deadline_at' => Carbon::now()->addDays(3),
            'status' => MashudBloodRequest::STATUS_OPEN,
            'created_at' => Carbon::now()->subDays(5),
        ]);

        BloodInventory::create([
            'bag_serial_number' => 'ANALYTICS-001',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'collection_date' => Carbon::today(),
            'expiry_date' => Carbon::today()->addDays(30),
            'status' => BloodInventory::STATUS_AVAILABLE,
        ]);

        $response = $this->actingAs($user)->get('/analytics?period=30');

        $response->assertStatus(200);
        $response->assertSee('Demand vs. Supply by Blood Group', false);
        $response->assertSee('O+', false);
    }

    public function test_analytics_shows_emergency_trend(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);

        MashudBloodRequest::create([
            'user_id' => User::factory()->create()->id,
            'patient_name' => 'Emergency Patient',
            'blood_group' => 'O-',
            'component_type' => 'whole_blood',
            'units_needed' => 1,
            'units_fulfilled' => 0,
            'hospital_name' => 'Central Hospital',
            'city' => 'Dhaka',
            'urgency' => 'critical',
            'deadline_at' => Carbon::now()->addDays(1),
            'status' => MashudBloodRequest::STATUS_OPEN,
            'is_emergency' => true,
            'created_at' => Carbon::today(),
        ]);

        $response = $this->actingAs($user)->get('/analytics');

        $response->assertStatus(200);
        $response->assertSee('Emergency Requests (Last 14 Days)', false);
    }

    public function test_analytics_shows_regional_demand(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);

        MashudBloodRequest::create([
            'user_id' => User::factory()->create()->id,
            'patient_name' => 'Patient',
            'blood_group' => 'A+',
            'component_type' => 'whole_blood',
            'units_needed' => 1,
            'units_fulfilled' => 0,
            'hospital_name' => 'Central Hospital',
            'city' => 'Chittagong',
            'urgency' => 'normal',
            'deadline_at' => Carbon::now()->addDays(3),
            'status' => MashudBloodRequest::STATUS_OPEN,
            'created_at' => Carbon::now()->subDays(2),
        ]);

        $response = $this->actingAs($user)->get('/analytics');

        $response->assertStatus(200);
        $response->assertSee('Regional Demand', false);
        $response->assertSee('Chittagong', false);
    }

    public function test_wastage_percentage_is_calculated(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);

        BloodInventory::create([
            'bag_serial_number' => 'WASTE-001',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'collection_date' => Carbon::today()->subDays(40),
            'expiry_date' => Carbon::today()->subDays(5),
            'status' => BloodInventory::STATUS_EXPIRED,
        ]);

        $response = $this->actingAs($user)->get('/analytics');

        $response->assertStatus(200);
        $response->assertSee('Unit Wastage', false);
    }
}
