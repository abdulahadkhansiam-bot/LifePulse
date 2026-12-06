<?php

namespace Tests\Feature;

use App\Models\Member4_Reehay\AbuseFlag;
use App\Models\Member4_Reehay\BloodRequest as ReehayBloodRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbuseFraudR14Test extends TestCase
{
    use RefreshDatabase;

    public function test_abuse_index_renders_for_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/abuse');

        $response->assertStatus(200);
        $response->assertSee('Spam & Fraud Moderation', false);
    }

    public function test_non_admin_cannot_access_abuse_moderation(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);

        $response = $this->actingAs($user)->get('/abuse');

        $response->assertStatus(403);
    }

    public function test_duplicate_requests_within_7_days_are_flagged(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $requester = User::factory()->create(['role' => 'requester']);

        $window = Carbon::now()->subDays(3);

        // Create 3 similar requests within the window
        for ($i = 0; $i < 3; $i++) {
            ReehayBloodRequest::create([
                'user_id' => $requester->id,
                'patient_name' => 'Patient ' . $i,
                'blood_group' => 'O+',
                'component_type' => 'whole_blood',
                'units_needed' => 1,
                'units_fulfilled' => 0,
                'hospital_name' => 'Central Hospital',
                'city' => 'Dhaka',
                'urgency' => 'normal',
                'deadline_at' => Carbon::now()->addDays(3),
                'status' => ReehayBloodRequest::STATUS_OPEN,
                'created_at' => $window->copy()->addHours($i),
            ]);
        }

        $this->actingAs($admin)->post('/abuse/scan');

        $this->assertDatabaseHas('abuse_flags', [
            'user_id' => $requester->id,
            'flag_type' => AbuseFlag::TYPE_DUPLICATE_REQUEST,
            'status' => AbuseFlag::STATUS_OPEN,
        ]);
    }

    public function test_high_posting_frequency_is_flagged(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $requester = User::factory()->create(['role' => 'requester']);

        // Create 8 requests today (threshold is 5)
        for ($i = 0; $i < 8; $i++) {
            ReehayBloodRequest::create([
                'user_id' => $requester->id,
                'patient_name' => 'Patient ' . $i,
                'blood_group' => 'A+',
                'component_type' => 'whole_blood',
                'units_needed' => 1,
                'units_fulfilled' => 0,
                'hospital_name' => 'Central Hospital',
                'city' => 'Dhaka',
                'urgency' => 'normal',
                'deadline_at' => Carbon::now()->addDays(3),
                'status' => ReehayBloodRequest::STATUS_OPEN,
                'created_at' => Carbon::today()->addHours($i),
            ]);
        }

        $this->actingAs($admin)->post('/abuse/scan');

        $this->assertDatabaseHas('abuse_flags', [
            'user_id' => $requester->id,
            'flag_type' => AbuseFlag::TYPE_HIGH_POSTING_FREQUENCY,
        ]);
    }

    public function test_admin_can_review_and_dismiss_a_flag(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $requester = User::factory()->create(['role' => 'requester']);

        $flag = AbuseFlag::create([
            'user_id' => $requester->id,
            'flag_type' => AbuseFlag::TYPE_DUPLICATE_REQUEST,
            'severity' => AbuseFlag::SEVERITY_WARNING,
            'reason' => 'Duplicate patient requests detected.',
            'status' => AbuseFlag::STATUS_OPEN,
        ]);

        $response = $this->actingAs($admin)->post("/abuse/{$flag->id}/review", [
            'status' => 'dismissed',
            'admin_notes' => 'Reviewed - false positive.',
        ]);

        $response->assertRedirect('/abuse');

        $this->assertDatabaseHas('abuse_flags', [
            'id' => $flag->id,
            'status' => 'dismissed',
            'reviewed_by' => $admin->id,
        ]);
    }

    public function test_already_reviewed_flag_cannot_be_reviewed_again(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $requester = User::factory()->create(['role' => 'requester']);

        $flag = AbuseFlag::create([
            'user_id' => $requester->id,
            'flag_type' => AbuseFlag::TYPE_DUPLICATE_REQUEST,
            'severity' => AbuseFlag::SEVERITY_WARNING,
            'reason' => 'Duplicate patient requests detected.',
            'status' => AbuseFlag::STATUS_ACTIONED,
            'reviewed_by' => $admin->id,
            'reviewed_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($admin)->post("/abuse/{$flag->id}/review", [
            'status' => 'dismissed',
            'admin_notes' => 'Trying again.',
        ]);

        $response->assertSessionHas('info');
        $this->assertDatabaseHas('abuse_flags', [
            'id' => $flag->id,
            'status' => AbuseFlag::STATUS_ACTIONED,
        ]);
    }
}
