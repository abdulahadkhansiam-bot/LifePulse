<?php

namespace Tests\Feature;

use App\Models\Member1_Rifaat\HospitalProfile;
use App\Models\Member3_Reehay\HospitalVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InstitutionalVerificationR19Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Route::has('verification.index')) {
            Route::middleware('web')->group(base_path('routes-snippets/web.member3_reehay.php'));
            app('router')->getRoutes()->refreshNameLookups();
            app('router')->getRoutes()->refreshActionLookups();
        }
    }

    public function test_hospital_can_submit_kyc_application_with_document(): void
    {
        Storage::fake('local');
        $hospitalUser = User::factory()->create(['role' => User::ROLE_HOSPITAL]);

        $file = UploadedFile::fake()->create('license.pdf', 120, 'application/pdf');

        $response = $this->actingAs($hospitalUser)->post('/verification', [
            'institution_name' => 'Dhaka Central Blood Bank',
            'institution_type' => 'blood_bank',
            'license_number' => 'dghs-bb-2026-99',
            'registration_authority' => 'DGHS Bangladesh',
            'license_expires_at' => now()->addYear()->toDateString(),
            'contact_person' => 'Dr. Rahman',
            'contact_phone' => '+880-1711-000000',
            'official_email' => 'info@dhakabloodbank.org',
            'city' => 'Dhaka',
            'address' => '123 Green Road, Dhaka',
            'document' => $file,
        ]);

        $verification = HospitalVerification::where('user_id', $hospitalUser->id)->firstOrFail();
        $response->assertRedirect("/verification/{$verification->id}");

        $this->assertEquals('DGHS-BB-2026-99', $verification->license_number);
        $this->assertEquals(HospitalVerification::STATUS_PENDING, $verification->status);
        $this->assertNotNull($verification->document_path);
        Storage::disk('local')->assertExists($verification->document_path);

        $this->assertDatabaseHas('verification_logs', [
            'hospital_verification_id' => $verification->id,
            'to_status' => HospitalVerification::STATUS_PENDING,
        ]);
    }

    public function test_admin_can_review_and_approve_application_and_sync_hospital_profile(): void
    {
        $hospitalUser = User::factory()->create(['role' => User::ROLE_HOSPITAL]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $profile = HospitalProfile::create([
            'user_id' => $hospitalUser->id,
            'hospital_name' => 'City Medical Center',
            'city' => 'Dhaka',
            'address' => '45 Dhanmondi',
            'latitude' => 23.7461,
            'longitude' => 90.3742,
            'is_verified' => false,
        ]);

        $verification = HospitalVerification::create([
            'user_id' => $hospitalUser->id,
            'hospital_profile_id' => $profile->id,
            'institution_name' => 'City Medical Center',
            'institution_type' => 'hospital',
            'license_number' => 'MOH-2026-77',
            'contact_person' => 'Dr. Karim',
            'contact_phone' => '+880-1700-111111',
            'official_email' => 'admin@citymedical.org',
            'city' => 'Dhaka',
            'address' => '45 Dhanmondi',
            'status' => HospitalVerification::STATUS_PENDING,
            'submitted_at' => now(),
        ]);

        // Move pending -> under_review
        $this->actingAs($admin)
            ->post("/verification/{$verification->id}/review", [
                'status' => HospitalVerification::STATUS_UNDER_REVIEW,
                'review_notes' => 'Checking license registry.',
            ])
            ->assertRedirect("/verification/{$verification->id}");

        // Move under_review -> approved
        $this->actingAs($admin)
            ->post("/verification/{$verification->id}/review", [
                'status' => HospitalVerification::STATUS_APPROVED,
                'review_notes' => 'All documents verified.',
            ])
            ->assertRedirect("/verification/{$verification->id}");

        $verification->refresh();
        $profile->refresh();

        $this->assertEquals(HospitalVerification::STATUS_APPROVED, $verification->status);
        $this->assertNotNull($verification->verified_badge_code);
        $this->assertTrue($profile->is_verified);

        // Public directory shows the verified institution
        auth()->logout();
        $this->get('/verified-institutions')
            ->assertStatus(200)
            ->assertSee('City Medical Center')
            ->assertSee($verification->verified_badge_code);
    }

    public function test_rejection_requires_reason_and_blocks_non_admin_access(): void
    {
        $hospitalUser = User::factory()->create(['role' => User::ROLE_HOSPITAL]);
        $otherUser = User::factory()->create(['role' => User::ROLE_DONOR]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $verification = HospitalVerification::create([
            'user_id' => $hospitalUser->id,
            'institution_name' => 'Example Clinic',
            'institution_type' => 'clinic',
            'license_number' => 'CL-101',
            'contact_person' => 'Manager',
            'contact_phone' => '01700000000',
            'official_email' => 'clinic@example.com',
            'city' => 'Sylhet',
            'address' => 'Zindabazar',
            'status' => HospitalVerification::STATUS_PENDING,
            'submitted_at' => now(),
        ]);

        // Unrelated user cannot view or review
        $this->actingAs($otherUser)->get("/verification/{$verification->id}")->assertStatus(403);
        $this->actingAs($hospitalUser)->post("/verification/{$verification->id}/review", [
            'status' => HospitalVerification::STATUS_APPROVED,
        ])->assertStatus(403);

        // Reject without reason fails gracefully with error flash
        $this->actingAs($admin)
            ->post("/verification/{$verification->id}/review", [
                'status' => HospitalVerification::STATUS_REJECTED,
            ])
            ->assertRedirect("/verification/{$verification->id}")
            ->assertSessionHas('error');

        $verification->refresh();
        $this->assertEquals(HospitalVerification::STATUS_PENDING, $verification->status);

        // Reject with reason succeeds
        $this->actingAs($admin)
            ->post("/verification/{$verification->id}/review", [
                'status' => HospitalVerification::STATUS_REJECTED,
                'rejection_reason' => 'Expired license certificate.',
            ])
            ->assertRedirect("/verification/{$verification->id}")
            ->assertSessionHas('success');

        $this->assertEquals(HospitalVerification::STATUS_REJECTED, $verification->fresh()->status);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $hospitalUser = User::factory()->create(['role' => User::ROLE_HOSPITAL]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $verification = HospitalVerification::create([
            'user_id' => $hospitalUser->id,
            'institution_name' => 'Alpha Hospital',
            'institution_type' => 'hospital',
            'license_number' => 'AH-2026',
            'contact_person' => 'Director',
            'contact_phone' => '01800000000',
            'official_email' => 'alpha@hospital.org',
            'city' => 'Chittagong',
            'address' => 'GEC Circle',
            'status' => HospitalVerification::STATUS_APPROVED,
            'verified_badge_code' => 'LP-VER-2026-ALPHA1',
            'submitted_at' => now(),
        ]);

        // Approved -> pending is not allowed (must suspend instead)
        $this->actingAs($admin)
            ->post("/verification/{$verification->id}/review", [
                'status' => HospitalVerification::STATUS_PENDING,
            ])
            ->assertRedirect("/verification/{$verification->id}")
            ->assertSessionHas('error');

        $this->assertEquals(HospitalVerification::STATUS_APPROVED, $verification->fresh()->status);
    }
}
