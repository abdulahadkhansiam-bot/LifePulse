<?php

namespace Tests\Feature;

use App\Models\Member1_Rifaat\BloodInventory;
use App\Models\Member4_Reehay\CommunityEvent;
use App\Models\Member4_Reehay\EventVolunteer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityEventR20Test extends TestCase
{
    use RefreshDatabase;

    public function test_camp_index_renders_public_events(): void
    {
        $response = $this->get('/camps');

        $response->assertStatus(200);
        $response->assertSee('Community Blood Camps', false);
    }

    public function test_authenticated_user_can_view_camp_create_form(): void
    {
        $user = User::factory()->create(['role' => 'donor']);

        $response = $this->actingAs($user)->get('/camps/create');

        $response->assertStatus(200);
        $response->assertSee('Create Community Camp', false);
    }

    public function test_hospital_staff_can_create_a_camp_event(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);

        $response = $this->actingAs($user)->post('/camps', [
            'title' => 'City Blood Donation Drive',
            'description' => 'Annual community blood donation camp.',
            'location' => 'Central Hospital Grounds',
            'city' => 'Dhaka',
            'event_date' => Carbon::now()->addDays(7)->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'capacity' => 20,
        ]);

        $response->assertRedirect('/camps');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('community_events', [
            'title' => 'City Blood Donation Drive',
            'city' => 'Dhaka',
            'status' => CommunityEvent::STATUS_PUBLISHED,
        ]);
    }

    public function test_camp_cannot_be_created_with_past_date(): void
    {
        $user = User::factory()->create(['role' => 'donor']);

        $response = $this->actingAs($user)->post('/camps', [
            'title' => 'Past Camp',
            'location' => 'Somewhere',
            'event_date' => Carbon::yesterday()->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'capacity' => 10,
        ]);

        $response->assertSessionHasErrors('event_date');
    }

    public function test_user_can_volunteer_for_a_camp(): void
    {
        $user = User::factory()->create(['role' => 'donor']);
        $event = CommunityEvent::create([
            'created_by' => $user->id,
            'title' => 'Volunteer Camp',
            'location' => 'City Hall',
            'city' => 'Dhaka',
            'event_date' => Carbon::now()->addDays(7),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'capacity' => 20,
            'status' => CommunityEvent::STATUS_PUBLISHED,
        ]);

        $response = $this->actingAs($user)->post("/camps/{$event->id}/volunteer", [
            'role' => 'intake',
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('event_volunteers', [
            'community_event_id' => $event->id,
            'volunteer_id' => $user->id,
            'role' => 'intake',
        ]);
    }

    public function test_user_cannot_double_register_for_same_camp(): void
    {
        $user = User::factory()->create(['role' => 'donor']);
        $event = CommunityEvent::create([
            'created_by' => $user->id,
            'title' => 'Double Register Camp',
            'location' => 'City Hall',
            'city' => 'Dhaka',
            'event_date' => Carbon::now()->addDays(7),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'capacity' => 20,
            'status' => CommunityEvent::STATUS_PUBLISHED,
        ]);

        EventVolunteer::create([
            'community_event_id' => $event->id,
            'volunteer_id' => $user->id,
            'role' => 'general',
            'confirmed' => false,
        ]);

        $response = $this->actingAs($user)->post("/camps/{$event->id}/volunteer", [
            'role' => 'screening',
        ]);

        $response->assertSessionHas('info');
        $this->assertCount(1, EventVolunteer::where('community_event_id', $event->id)
            ->where('volunteer_id', $user->id)
            ->get());
    }

    public function test_camp_details_show_volunteer_roster(): void
    {
        $user = User::factory()->create(['role' => 'donor']);
        $event = CommunityEvent::create([
            'created_by' => $user->id,
            'title' => 'Roster Camp',
            'location' => 'City Hall',
            'city' => 'Dhaka',
            'event_date' => Carbon::now()->addDays(7),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'capacity' => 20,
            'status' => CommunityEvent::STATUS_PUBLISHED,
        ]);

        $volunteer2 = User::factory()->create(['role' => 'donor']);
        EventVolunteer::create([
            'community_event_id' => $event->id,
            'volunteer_id' => $volunteer2->id,
            'role' => 'screening',
            'confirmed' => true,
        ]);

        $response = $this->get("/camps/{$event->id}");

        $response->assertStatus(200);
        $response->assertSee('Roster Camp', false);
        $response->assertSee($volunteer2->name, false);
    }

    public function test_collected_units_synced_to_inventory(): void
    {
        $user = User::factory()->create(['role' => 'hospital']);
        $event = CommunityEvent::create([
            'created_by' => $user->id,
            'title' => 'Sync Camp',
            'location' => 'City Hall',
            'city' => 'Dhaka',
            'event_date' => Carbon::today(),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'capacity' => 20,
            'status' => CommunityEvent::STATUS_COMPLETED,
            'units_collected' => 0,
            'units_synced_to_inventory' => false,
        ]);

        $response = $this->actingAs($user)->post("/camps/{$event->id}/sync-units", [
            'units_collected' => 5,
        ]);

        $response->assertRedirect('/camps');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('community_events', [
            'id' => $event->id,
            'units_collected' => 5,
            'units_synced_to_inventory' => true,
            'status' => CommunityEvent::STATUS_COMPLETED,
        ]);

        // Verify inventory units were created
        $this->assertCount(5, BloodInventory::where('bag_serial_number', 'like', 'CAMP-' . $event->id . '-%')->get());
    }
}
