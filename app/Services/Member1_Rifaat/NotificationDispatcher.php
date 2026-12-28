<?php

namespace App\Services\Member1_Rifaat;

use App\Mail\Member1_Rifaat\LifePulseAlertMail;
use App\Models\Member1_Rifaat\NotificationDeliveryLog;
use App\Models\Member1_Rifaat\NotificationPreference;
use App\Models\Member1_Rifaat\UserNotification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationDispatcher
{
    /**
     * Dispatch in-app notification and optional email alert while respecting user preferences
     * and recording immutable delivery audit logs (Feature R17).
     *
     * @param  array<string, mixed>  $metadata
     */
    public function dispatch(
        User $recipient,
        string $title,
        string $message,
        string $category = UserNotification::CATEGORY_SYSTEM,
        string $severity = UserNotification::SEVERITY_INFO,
        ?string $actionUrl = null,
        ?string $actionLabel = null,
        array $metadata = [],
        ?string $declineUrl = null,
    ): ?UserNotification {
        $prefs = NotificationPreference::forUser($recipient->id);
        $allowedByCategory = $prefs->allowsCategory($category, $severity);
        $now = Carbon::now();

        $notification = null;

        // 1. In-App Channel
        if ($prefs->in_app_enabled && $allowedByCategory) {
            $notification = UserNotification::create([
                'user_id' => $recipient->id,
                'category' => $category,
                'severity' => $severity,
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
                'action_label' => $actionLabel,
                'metadata' => $metadata,
                'is_read' => false,
            ]);

            NotificationDeliveryLog::create([
                'user_id' => $recipient->id,
                'user_notification_id' => $notification->id,
                'channel' => NotificationDeliveryLog::CHANNEL_IN_APP,
                'category' => $category,
                'recipient_address' => 'in-app://user/' . $recipient->id,
                'subject' => $title,
                'status' => NotificationDeliveryLog::STATUS_DELIVERED,
                'dispatched_at' => $now,
            ]);
        } else {
            NotificationDeliveryLog::create([
                'user_id' => $recipient->id,
                'user_notification_id' => null,
                'channel' => NotificationDeliveryLog::CHANNEL_IN_APP,
                'category' => $category,
                'recipient_address' => 'in-app://user/' . $recipient->id,
                'subject' => $title,
                'status' => NotificationDeliveryLog::STATUS_SKIPPED,
                'dispatched_at' => $now,
            ]);
        }

        // 2. Email Channel
        if ($prefs->email_enabled && $allowedByCategory && ! empty($recipient->email)) {
            try {
                Mail::to($recipient->email)->send(new LifePulseAlertMail(
                    alertTitle: $title,
                    alertMessage: $message,
                    category: $category,
                    severity: $severity,
                    actionUrl: $actionUrl,
                    actionLabel: $actionLabel,
                    declineUrl: $declineUrl,
                ));

                NotificationDeliveryLog::create([
                    'user_id' => $recipient->id,
                    'user_notification_id' => $notification?->id,
                    'channel' => NotificationDeliveryLog::CHANNEL_EMAIL,
                    'category' => $category,
                    'recipient_address' => $recipient->email,
                    'subject' => $title,
                    'status' => NotificationDeliveryLog::STATUS_SENT,
                    'dispatched_at' => $now,
                ]);
            } catch (Throwable $e) {
                NotificationDeliveryLog::create([
                    'user_id' => $recipient->id,
                    'user_notification_id' => $notification?->id,
                    'channel' => NotificationDeliveryLog::CHANNEL_EMAIL,
                    'category' => $category,
                    'recipient_address' => $recipient->email,
                    'subject' => $title,
                    'status' => NotificationDeliveryLog::STATUS_FAILED,
                    'error_message' => substr($e->getMessage(), 0, 500),
                    'dispatched_at' => $now,
                ]);
            }
        } else {
            NotificationDeliveryLog::create([
                'user_id' => $recipient->id,
                'user_notification_id' => $notification?->id,
                'channel' => NotificationDeliveryLog::CHANNEL_EMAIL,
                'category' => $category,
                'recipient_address' => $recipient->email ?: 'missing-email',
                'subject' => $title,
                'status' => NotificationDeliveryLog::STATUS_SKIPPED,
                'dispatched_at' => $now,
            ]);
        }

        return $notification;
    }
}
