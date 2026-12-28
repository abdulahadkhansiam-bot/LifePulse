<?php

namespace Tests\Feature;

use App\Mail\Member1_Rifaat\LifePulseAlertMail;
use App\Models\Member1_Rifaat\NotificationDeliveryLog;
use App\Models\Member1_Rifaat\NotificationPreference;
use App\Models\Member1_Rifaat\UserNotification;
use App\Models\User;
use App\Services\Member1_Rifaat\NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationCenterR17Test extends TestCase
{
    use RefreshDatabase;

    public function test_notification_center_renders_with_unread_badge_counter(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_DONOR]);

        UserNotification::create([
            'user_id' => $user->id,
            'category' => UserNotification::CATEGORY_SYSTEM,
            'severity' => UserNotification::SEVERITY_INFO,
            'title' => 'Unread Welcome Alert',
            'message' => 'Your donor profile is active.',
            'is_read' => false,
        ]);

        $response = $this->actingAs($user)->get('/notifications');

        $response->assertStatus(200);
        $response->assertSee('User Notification Center');
        $response->assertSee('Unread Welcome Alert');
        $response->assertSee('1 Unread');
        $response->assertSee('data-unread-badge', false);
    }

    public function test_dispatcher_sends_in_app_and_email_and_logs_audit_records(): void
    {
        Mail::fake();

        $user = User::factory()->create(['role' => User::ROLE_DONOR, 'email' => 'donor@lifepulse.org']);
        $dispatcher = app(NotificationDispatcher::class);

        $dispatcher->dispatch(
            recipient: $user,
            title: 'Urgent O+ Needed',
            message: 'Please respond if available.',
            category: UserNotification::CATEGORY_OUTREACH,
            severity: UserNotification::SEVERITY_WARNING,
        );

        Mail::assertSent(LifePulseAlertMail::class, function ($mail) {
            return $mail->hasTo('donor@lifepulse.org');
        });

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $user->id,
            'title' => 'Urgent O+ Needed',
            'is_read' => false,
        ]);

        $this->assertDatabaseHas('notification_delivery_logs', [
            'user_id' => $user->id,
            'channel' => NotificationDeliveryLog::CHANNEL_IN_APP,
            'status' => NotificationDeliveryLog::STATUS_DELIVERED,
        ]);

        $this->assertDatabaseHas('notification_delivery_logs', [
            'user_id' => $user->id,
            'channel' => NotificationDeliveryLog::CHANNEL_EMAIL,
            'status' => NotificationDeliveryLog::STATUS_SENT,
        ]);
    }

    public function test_preferences_filter_disabled_categories_unless_critical_override_applies(): void
    {
        Mail::fake();

        $user = User::factory()->create(['role' => User::ROLE_DONOR]);

        $this->actingAs($user)->post('/notifications/preferences', [
            'in_app_enabled' => '1',
            'email_enabled' => '0',
            'outreach_alerts' => '1',
            'expiry_alerts' => '0',
            'eligibility_alerts' => '1',
            'emergency_override' => '1',
        ])->assertRedirect('/notifications');

        $prefs = NotificationPreference::forUser($user->id);
        $this->assertFalse($prefs->email_enabled);
        $this->assertFalse($prefs->expiry_alerts);

        $dispatcher = app(NotificationDispatcher::class);

        // Non-critical expiry warning should be skipped due to preference
        $skipped = $dispatcher->dispatch(
            recipient: $user,
            title: 'Routine Expiry Warning',
            message: 'Unit expiring in 5 days.',
            category: UserNotification::CATEGORY_EXPIRY,
            severity: UserNotification::SEVERITY_WARNING,
        );
        $this->assertNull($skipped);
        $this->assertDatabaseHas('notification_delivery_logs', [
            'user_id' => $user->id,
            'subject' => 'Routine Expiry Warning',
            'status' => NotificationDeliveryLog::STATUS_SKIPPED,
        ]);

        // Critical alert bypasses category mute because emergency_override = true, email still disabled
        $critical = $dispatcher->dispatch(
            recipient: $user,
            title: 'SOS Emergency Alert',
            message: 'Immediate blood needed!',
            category: UserNotification::CATEGORY_EXPIRY,
            severity: UserNotification::SEVERITY_CRITICAL,
        );
        $this->assertNotNull($critical);
        Mail::assertNothingSent();
    }

    public function test_user_can_mark_read_mark_all_read_and_delete_own_notification(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_DONOR]);
        $otherUser = User::factory()->create(['role' => User::ROLE_DONOR]);

        $n1 = UserNotification::create([
            'user_id' => $user->id,
            'title' => 'Alert 1',
            'message' => 'Body 1',
            'is_read' => false,
        ]);
        $n2 = UserNotification::create([
            'user_id' => $user->id,
            'title' => 'Alert 2',
            'message' => 'Body 2',
            'is_read' => false,
        ]);
        $otherNotification = UserNotification::create([
            'user_id' => $otherUser->id,
            'title' => 'Other User Alert',
            'message' => 'Private',
            'is_read' => false,
        ]);

        $this->actingAs($user)->post("/notifications/{$n1->id}/read")
            ->assertRedirect('/notifications');
        $this->assertTrue($n1->fresh()->is_read);
        $this->assertEquals(1, UserNotification::unreadCountFor($user->id));

        // Cannot read another user's notification
        $this->actingAs($user)->post("/notifications/{$otherNotification->id}/read")
            ->assertStatus(404);

        // Mark all read
        $this->actingAs($user)->post('/notifications/read-all')
            ->assertRedirect('/notifications');
        $this->assertEquals(0, UserNotification::unreadCountFor($user->id));

        // Delete notification
        $this->actingAs($user)->delete("/notifications/{$n2->id}")
            ->assertRedirect('/notifications');
        $this->assertDatabaseMissing('user_notifications', ['id' => $n2->id]);
    }
}
