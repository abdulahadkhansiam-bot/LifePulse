<?php

namespace Tests\Feature;

use App\Models\Member4_Reehay\ClinicalScreeningRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicalScreeningR10Test extends TestCase
{
    use RefreshDatabase;

    public function test_screening_index_renders_for_hospital_staff(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);

        $response = $this->actingAs($user)->get('/screening');

        $response->assertStatus(200);
        $response->assertSee('Clinical Donor Screening', false);
    }

    public function test_donor_is_redirected_if_not_hospital_staff(): void
    {
        $user = User::factory()->create(['role' => 'donor']);

        $response = $this->actingAs($user)->get('/screening');

        $response->assertStatus(403);
    }

    public function test_screening_create_form_renders_for_donor(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);
        $donor = User::factory()->create(['role' => 'donor']);

        $response = $this->actingAs($user)->get("/screening/donor/{$donor->id}/create");

        $response->assertStatus(200);
        $response->assertSee('Record Clinical Screening', false);
        $response->assertSee($donor->name, false);
    }

    public function test_hospital_staff_can_record_clinical_screening(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);
        $donor = User::factory()->create(['role' => 'donor']);

        $response = $this->actingAs($user)->post("/screening/donor/{$donor->id}", [
            'date_of_birth' => Carbon::now()->subYears(25)->format('Y-m-d'),
            'gender' => 'male',
            'weight_kg' => 68.5,
            'blood_group' => 'O+',
            'heart_rate' => 72,
            'blood_pressure_systolic' => 120,
            'blood_pressure_diastolic' => 80,
            'temperature_c' => 36.8,
            'hemoglobin_g_dl' => 14.2,
            'has_recent_tattoo' => false,
            'has_recent_surgery' => false,
            'has_fever_infection' => false,
            'has_chronic_illness' => false,
            'is_pregnant_or_breastfeeding' => false,
            'notes' => 'Healthy donor',
        ]);

        $response->assertRedirect('/screening');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('clinical_screening_records', [
            'user_id' => $donor->id,
            'screened_by' => $user->id,
            'deferral_type' => ClinicalScreeningRecord::DEFERRAL_NONE,
        ]);
    }

    public function test_chronic_illness_results_in_permanent_deferral(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);
        $donor = User::factory()->create(['role' => 'donor']);

        $this->actingAs($user)->post("/screening/donor/{$donor->id}", [
            'date_of_birth' => Carbon::now()->subYears(30)->format('Y-m-d'),
            'gender' => 'female',
            'weight_kg' => 60,
            'blood_group' => 'A+',
            'has_chronic_illness' => true,
        ]);

        $screening = ClinicalScreeningRecord::where('user_id', $donor->id)->first();
        $this->assertEquals(ClinicalScreeningRecord::DEFERRAL_PERMANENT, $screening->deferral_type);
    }

    public function test_underage_donor_is_temporarily_deferred(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);
        $donor = User::factory()->create(['role' => 'donor']);

        $this->actingAs($user)->post("/screening/donor/{$donor->id}", [
            'date_of_birth' => Carbon::now()->subYears(16)->format('Y-m-d'),
            'gender' => 'male',
            'weight_kg' => 55,
            'blood_group' => 'O+',
        ]);

        $screening = ClinicalScreeningRecord::where('user_id', $donor->id)->first();
        $this->assertEquals(ClinicalScreeningRecord::DEFERRAL_TEMPORARY, $screening->deferral_type);
        $this->assertNotNull($screening->deferral_until);
    }

    public function test_pending_reset_donors_are_listed(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);
        $donor = User::factory()->create(['role' => 'donor']);

        ClinicalScreeningRecord::create([
            'user_id' => $donor->id,
            'screened_by' => $user->id,
            'screening_date' => Carbon::now(),
            'deferral_type' => ClinicalScreeningRecord::DEFERRAL_TEMPORARY,
            'deferral_reason' => 'Underweight',
            'deferral_until' => Carbon::yesterday(),
            'eligibility_reset_date' => Carbon::yesterday(),
        ]);

        $response = $this->actingAs($user)->get('/screening/resets');

        $response->assertStatus(200);
        $response->assertSee($donor->name, false);
    }

    public function test_temporary_deferral_can_be_reset(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);
        $donor = User::factory()->create(['role' => 'donor']);

        $screening = ClinicalScreeningRecord::create([
            'user_id' => $donor->id,
            'screened_by' => $user->id,
            'screening_date' => Carbon::now(),
            'deferral_type' => ClinicalScreeningRecord::DEFERRAL_TEMPORARY,
            'deferral_until' => Carbon::yesterday(),
            'eligibility_reset_date' => Carbon::yesterday(),
        ]);

        $response = $this->actingAs($user)->post("/screening/{$screening->id}/reset");

        $response->assertRedirect('/screening/resets');

        $this->assertDatabaseHas('clinical_screening_records', [
            'id' => $screening->id,
            'deferral_type' => ClinicalScreeningRecord::DEFERRAL_NONE,
        ]);
    }
}
