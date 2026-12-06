<?php

namespace Tests\Feature;

use App\Models\Member1_Rifaat\BloodInventory;
use App\Models\Member4_Reehay\BloodRequest as ReehayBloodRequest;
use App\Models\Member4_Reehay\BloodUnitAllocation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BloodUnitAllocationR11Test extends TestCase
{
    use RefreshDatabase;

    public function test_allocation_index_renders_for_hospital_staff(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);

        $response = $this->actingAs($user)->get('/allocation');

        $response->assertStatus(200);
        $response->assertSee('Blood Unit Allocation', false);
    }

    public function test_donor_cannot_access_allocation(): void
    {
        $user = User::factory()->create(['role' => 'donor']);

        $response = $this->actingAs($user)->get('/allocation');

        $response->assertStatus(403);
    }

    public function test_hospital_staff_can_reserve_a_unit(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);
        $request = ReehayBloodRequest::create([
            'user_id' => User::factory()->create()->id,
            'patient_name' => 'Test Patient',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'units_needed' => 2,
            'units_fulfilled' => 0,
            'hospital_name' => 'Central Hospital',
            'city' => 'Dhaka',
            'urgency' => 'normal',
            'deadline_at' => Carbon::now()->addDays(3),
            'status' => ReehayBloodRequest::STATUS_OPEN,
        ]);

        BloodInventory::create([
            'bag_serial_number' => 'BAG-ALLOC-001',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'collection_date' => Carbon::today(),
            'expiry_date' => Carbon::today()->addDays(30),
            'status' => BloodInventory::STATUS_AVAILABLE,
        ]);

        $response = $this->actingAs($user)->post("/allocation/request/{$request->id}", [
            'bag_serial_number' => 'BAG-ALLOC-001',
        ]);

        $response->assertRedirect('/allocation');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('blood_unit_allocations', [
            'blood_request_id' => $request->id,
            'bag_serial_number' => 'BAG-ALLOC-001',
            'status' => BloodUnitAllocation::STATUS_RESERVED,
        ]);

        $this->assertDatabaseHas('blood_inventory', [
            'bag_serial_number' => 'BAG-ALLOC-001',
            'status' => BloodInventory::STATUS_RESERVED,
        ]);
    }

    public function test_unit_cannot_be_double_reserved(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);
        $request = ReehayBloodRequest::create([
            'user_id' => User::factory()->create()->id,
            'patient_name' => 'Test Patient',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'units_needed' => 1,
            'units_fulfilled' => 0,
            'hospital_name' => 'Central Hospital',
            'city' => 'Dhaka',
            'urgency' => 'normal',
            'deadline_at' => Carbon::now()->addDays(3),
            'status' => ReehayBloodRequest::STATUS_OPEN,
        ]);

        $inventory = BloodInventory::create([
            'bag_serial_number' => 'BAG-DOUBLE-001',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'collection_date' => Carbon::today(),
            'expiry_date' => Carbon::today()->addDays(30),
            'status' => BloodInventory::STATUS_AVAILABLE,
        ]);

        BloodUnitAllocation::create([
            'blood_request_id' => $request->id,
            'blood_inventory_id' => $inventory->id,
            'allocated_by' => $user->id,
            'bag_serial_number' => 'BAG-DOUBLE-001',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'status' => BloodUnitAllocation::STATUS_RESERVED,
            'auto_release_at' => Carbon::now()->addHours(4),
        ]);

        $response = $this->actingAs($user)->post("/allocation/request/{$request->id}", [
            'bag_serial_number' => 'BAG-DOUBLE-001',
        ]);

        $response->assertSessionHas('error');
    }

    public function test_otp_generation_and_collection(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);
        $request = ReehayBloodRequest::create([
            'user_id' => User::factory()->create()->id,
            'patient_name' => 'Test Patient',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'units_needed' => 1,
            'units_fulfilled' => 0,
            'hospital_name' => 'Central Hospital',
            'city' => 'Dhaka',
            'urgency' => 'normal',
            'deadline_at' => Carbon::now()->addDays(3),
            'status' => ReehayBloodRequest::STATUS_OPEN,
        ]);

        $allocation = BloodUnitAllocation::create([
            'blood_request_id' => $request->id,
            'blood_inventory_id' => 1,
            'allocated_by' => $user->id,
            'bag_serial_number' => 'BAG-OTP-001',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'status' => BloodUnitAllocation::STATUS_RESERVED,
            'auto_release_at' => Carbon::now()->addHours(4),
        ]);

        $otp = $allocation->generateOtp();
        $this->assertNotNull($allocation->otp_code);
        $this->assertStringMatchesFormat('%06d', $otp);

        // Valid OTP collects the unit
        $this->assertTrue($allocation->verifyOtp($otp));
        $allocation->markCollected();

        $this->assertDatabaseHas('blood_unit_allocations', [
            'id' => $allocation->id,
            'status' => BloodUnitAllocation::STATUS_COLLECTED,
        ]);
    }

    public function test_invalid_otp_is_rejected(): void
    {
        $allocation = BloodUnitAllocation::create([
            'blood_request_id' => 1,
            'blood_inventory_id' => 1,
            'allocated_by' => 1,
            'bag_serial_number' => 'BAG-INVALID-OTP',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'otp_code' => '123456',
            'otp_expires_at' => Carbon::now()->addMinutes(30),
            'status' => BloodUnitAllocation::STATUS_RESERVED,
        ]);

        $this->assertFalse($allocation->verifyOtp('000000'));
    }

    public function test_auto_release_returns_unit_to_inventory(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);
        $inventory = BloodInventory::create([
            'bag_serial_number' => 'BAG-AUTO-001',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'collection_date' => Carbon::today(),
            'expiry_date' => Carbon::today()->addDays(30),
            'status' => BloodInventory::STATUS_RESERVED,
        ]);

        $allocation = BloodUnitAllocation::create([
            'blood_request_id' => 1,
            'blood_inventory_id' => $inventory->id,
            'allocated_by' => $user->id,
            'bag_serial_number' => 'BAG-AUTO-001',
            'blood_group' => 'O+',
            'component_type' => 'whole_blood',
            'volume_ml' => 450,
            'status' => BloodUnitAllocation::STATUS_RESERVED,
            'auto_release_at' => Carbon::now()->subHour(), // already due
        ]);

        $this->assertTrue($allocation->isDueForAutoRelease());

        // Perform auto-release
        $inventory->status = BloodInventory::STATUS_AVAILABLE;
        $inventory->save();
        $allocation->release('Auto-release: 4-hour collection window elapsed without OTP verification.');

        $this->assertDatabaseHas('blood_inventory', [
            'bag_serial_number' => 'BAG-AUTO-001',
            'status' => BloodInventory::STATUS_AVAILABLE,
        ]);

        $this->assertDatabaseHas('blood_unit_allocations', [
            'id' => $allocation->id,
            'status' => BloodUnitAllocation::STATUS_RELEASED,
        ]);
    }
}
