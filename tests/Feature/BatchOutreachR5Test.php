<?php

namespace Tests\Feature;

use App\Models\Member1_Rifaat\DonorProfile;
use App\Models\Member1_Rifaat\OutreachBatch;
use App\Models\Member1_Rifaat\OutreachResponse;
use App\Models\Member1_Rifaat\UserNotification;
use App\Models\Member4_Mashud\BloodRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BatchOutreachR5Test extends TestCase
{
    use RefreshDatabase;

    public function test_outreach_status_renders_for_hospital_staff_and_blocks_donors(): void
    {
        $hospital = User::factory()->create(['role' => User::ROLE_HOSPITAL]);
        $donor = User::factory()->create(['role' => User::ROLE_DONOR]);

        $this->actingAs($hospital)
            ->get('/outreach/status')
            ->assertStatus(200)
            ->assertSee('Batch Outreach Management');

        $this->actingAs($donor)
            ->get('/outreach/status')
            ->assertStatus(403);
    }

    public function test_batch_dispatch_prioritizes_eligible_compatible_donors_and_skips_deferred(): void
    {
        Mail::fake();

        $staff = User::factory()->create(['role' => User::ROLE_HOSPITAL]);
        $requester = User::factory()->create(['role' => User::ROLE_REQUESTER]);

        $request = BloodRequest::create([
            'user_id' => $requester->id,
            'patient_name' => 'Critical Patient',
            'blood_group' => 'A+',
            'component_type' => 'whole_blood',
            'units_needed' => 2,
            'hospital_name' => 'City General Hospital',
            'urgency' => 'critical',
            'deadline_at' => Carbon::now()->addHours(12),
            'status' => BloodRequest::STATUS_OPEN,
        ]);

        // Exact + Eligible
        $exactEligible = User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'A+', 'status' => 'active']);
        DonorProfile::create([
            'user_id' => $exactEligible->id,
            'blood_group' => 'A+',
            'is_eligible' => true,
            'eligibility_status' => DonorProfile::STATUS_ELIGIBLE,
        ]);

        // Compatible + Eligible
        $compatibleEligible = User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'O-', 'status' => 'active']);
        DonorProfile::create([
            'user_id' => $compatibleEligible->id,
            'blood_group' => 'O-',
            'is_eligible' => true,
            'eligibility_status' => DonorProfile::STATUS_ELIGIBLE,
        ]);

        // Deferred Donor (must be excluded)
        $deferredDonor = User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'A+', 'status' => 'active']);
        DonorProfile::create([
            'user_id' => $deferredDonor->id,
            'blood_group' => 'A+',
            'is_eligible' => false,
            'eligibility_status' => DonorProfile::STATUS_PERMANENTLY_DEFERRED,
        ]);

        // Incompatible Blood Group B+ (must be excluded for A+ recipient)
        User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'B+', 'status' => 'active']);

        $response = $this->actingAs($staff)->post('/outreach/dispatch', [
            'blood_request_id' => $request->id,
            'batch_size' => 5,
            'timeout_minutes' => 15,
        ]);

        $response->assertRedirect('/outreach/status');
        $response->assertSessionHas('success');

        $batch = OutreachBatch::where('blood_request_id', $request->id)->first();
        $this->assertNotNull($batch);
        $this->assertEquals(1, $batch->batch_number);
        $this->assertEquals(OutreachBatch::STATUS_DISPATCHED, $batch->status);

        $responses = $batch->responses()->orderBy('priority_rank')->get();
        $this->assertCount(2, $responses);
        $this->assertEquals($exactEligible->id, $responses[0]->donor_id);
        $this->assertEquals(OutreachResponse::MATCH_EXACT, $responses[0]->match_type);
        $this->assertEquals($compatibleEligible->id, $responses[1]->donor_id);
        $this->assertEquals(OutreachResponse::MATCH_COMPATIBLE, $responses[1]->match_type);

        // Notifications were dispatched to the selected donors
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $exactEligible->id,
            'category' => UserNotification::CATEGORY_OUTREACH,
        ]);
    }

    public function test_one_click_accept_token_fulfills_request_and_prevents_reuse(): void
    {
        Mail::fake();

        $staff = User::factory()->create(['role' => User::ROLE_HOSPITAL]);
        $donor = User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'O+', 'status' => 'active']);

        $request = BloodRequest::create([
            'user_id' => $staff->id,
            'patient_name' => 'Single Unit Case',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'units_needed' => 1,
            'hospital_name' => 'Dhaka Medical',
            'urgency' => 'urgent',
            'deadline_at' => Carbon::now()->addHours(8),
            'status' => BloodRequest::STATUS_OPEN,
        ]);

        $this->actingAs($staff)->post('/outreach/dispatch', [
            'blood_request_id' => $request->id,
            'batch_size' => 2,
            'timeout_minutes' => 15,
        ]);

        $outreachResponse = OutreachResponse::where('donor_id', $donor->id)->firstOrFail();

        // Click one-click Accept link
        $acceptResp = $this->actingAs($donor)->get("/outreach/respond/{$outreachResponse->action_token}/accept");
        $acceptResp->assertRedirect('/notifications');
        $acceptResp->assertSessionHas('success');

        $outreachResponse->refresh();
        $request->refresh();

        $this->assertEquals(OutreachResponse::STATUS_ACCEPTED, $outreachResponse->status);
        $this->assertEquals(1, $request->units_fulfilled);
        $this->assertEquals(BloodRequest::STATUS_FULFILLED, $request->status);
        $this->assertEquals(OutreachBatch::STATUS_COMPLETED, $outreachResponse->batch->status);

        // Reuse attempt must not fulfill twice
        $reuseResp = $this->actingAs($donor)->get("/outreach/respond/{$outreachResponse->action_token}/accept");
        $reuseResp->assertSessionHas('info');
        $this->assertEquals(1, $request->fresh()->units_fulfilled);
    }

    public function test_timeout_auto_escalates_to_next_batch_and_expires_old_tokens(): void
    {
        Mail::fake();

        $staff = User::factory()->create(['role' => User::ROLE_HOSPITAL]);
        $donor1 = User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'O+', 'status' => 'active']);
        $donor2 = User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'O+', 'status' => 'active']);

        $request = BloodRequest::create([
            'user_id' => $staff->id,
            'patient_name' => 'Escalation Patient',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'units_needed' => 1,
            'hospital_name' => 'Square Hospital',
            'urgency' => 'critical',
            'deadline_at' => Carbon::now()->addHours(10),
            'status' => BloodRequest::STATUS_OPEN,
        ]);

        // Dispatch Batch #1 of size 1
        $this->actingAs($staff)->post('/outreach/dispatch', [
            'blood_request_id' => $request->id,
            'batch_size' => 1,
            'timeout_minutes' => 10,
        ]);

        $batch1 = OutreachBatch::where('blood_request_id', $request->id)->where('batch_number', 1)->firstOrFail();
        $batch1Response = $batch1->responses()->firstOrFail();

        // Simulate timeout
        $batch1->update(['expires_at' => Carbon::now()->subMinute()]);

        $this->artisan('outreach:escalate')->assertExitCode(0);

        $batch1->refresh();
        $batch1Response->refresh();

        $this->assertEquals(OutreachBatch::STATUS_TIMED_OUT, $batch1->status);
        $this->assertEquals(OutreachResponse::STATUS_EXPIRED, $batch1Response->status);

        $batch2 = OutreachBatch::where('blood_request_id', $request->id)->where('batch_number', 2)->first();
        $this->assertNotNull($batch2);
        $this->assertEquals(OutreachBatch::STATUS_DISPATCHED, $batch2->status);
        $this->assertNotEquals($batch1Response->donor_id, $batch2->responses()->first()->donor_id);

        // Old token from Batch #1 must reject acceptance
        $expiredAttempt = $this->get("/outreach/respond/{$batch1Response->action_token}/accept");
        $expiredAttempt->assertSessionHas('error');
    }

    public function test_all_donors_declining_auto_escalates_immediately(): void
    {
        Mail::fake();

        $staff = User::factory()->create(['role' => User::ROLE_HOSPITAL]);
        User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'B+', 'status' => 'active']);
        User::factory()->create(['role' => User::ROLE_DONOR, 'blood_group' => 'B+', 'status' => 'active']);

        $request = BloodRequest::create([
            'user_id' => $staff->id,
            'patient_name' => 'Decline Cascade Patient',
            'blood_group' => 'B+',
            'component_type' => 'whole_blood',
            'units_needed' => 1,
            'hospital_name' => 'Evercare Hospital',
            'urgency' => 'normal',
            'deadline_at' => Carbon::now()->addHours(10),
            'status' => BloodRequest::STATUS_OPEN,
        ]);

        $this->actingAs($staff)->post('/outreach/dispatch', [
            'blood_request_id' => $request->id,
            'batch_size' => 1,
            'timeout_minutes' => 15,
        ]);

        $batch1Response = OutreachResponse::firstOrFail();

        $this->get("/outreach/respond/{$batch1Response->action_token}/decline")
            ->assertSessionHas('success');

        $this->assertEquals(OutreachBatch::STATUS_TIMED_OUT, $batch1Response->batch->fresh()->status);
        $this->assertDatabaseHas('outreach_batches', [
            'blood_request_id' => $request->id,
            'batch_number' => 2,
            'status' => OutreachBatch::STATUS_DISPATCHED,
        ]);
    }
}
