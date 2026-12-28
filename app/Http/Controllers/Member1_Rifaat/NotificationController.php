<?php

namespace App\Http\Controllers\Member1_Rifaat;

use App\Http\Controllers\Controller;
use App\Models\Member1_Rifaat\NotificationDeliveryLog;
use App\Models\Member1_Rifaat\NotificationPreference;
use App\Models\Member1_Rifaat\UserNotification;
use App\Services\Member1_Rifaat\NotificationDispatcher;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationDispatcher $dispatcher
    ) {}

    /**
     * Display the user notification center, preferences, and delivery audit logs (Feature R17).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $category = $request->query('category', 'all');
        $filter = $request->query('filter', 'all');

        $query = UserNotification::where('user_id', $user->id);

        if ($category !== 'all' && in_array($category, [
            UserNotification::CATEGORY_OUTREACH,
            UserNotification::CATEGORY_EXPIRY,
            UserNotification::CATEGORY_ELIGIBILITY,
            UserNotification::CATEGORY_EMERGENCY,
            UserNotification::CATEGORY_SYSTEM,
        ], true)) {
            $query->where('category', $category);
        }

        if ($filter === 'unread') {
            $query->where('is_read', false);
        }

        $notifications = $query->latest()->limit(50)->get();
        $unreadCount = UserNotification::unreadCountFor($user->id);
        $preferences = NotificationPreference::forUser($user->id);

        $deliveryLogs = NotificationDeliveryLog::where('user_id', $user->id)
            ->latest('dispatched_at')
            ->limit(30)
            ->get();

        $view = view()->exists('notifications.index')
            ? 'notifications.index'
            : 'member1_rifaat.notifications.index';

        return view($view, [
            'user' => $user,
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'preferences' => $preferences,
            'deliveryLogs' => $deliveryLogs,
            'selectedCategory' => $category,
            'selectedFilter' => $filter,
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(Request $request, int $id): RedirectResponse
    {
        $notification = UserNotification::where('user_id', $request->user()->id)
            ->findOrFail($id);

        if (! $notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => Carbon::now(),
            ]);
        }

        return redirect()->route('notifications.index')
            ->with('success', 'Notification marked as read.');
    }

    /**
     * Mark all unread notifications for the authenticated user as read.
     */
    public function markAllAsRead(Request $request): RedirectResponse
    {
        $updated = UserNotification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => Carbon::now(),
            ]);

        return redirect()->route('notifications.index')
            ->with('success', "{$updated} unread notification(s) marked as read.");
    }

    /**
     * Update user notification channel & category preferences.
     */
    public function updatePreferences(Request $request): RedirectResponse
    {
        $prefs = NotificationPreference::forUser($request->user()->id);

        $prefs->update([
            'in_app_enabled' => $request->boolean('in_app_enabled'),
            'email_enabled' => $request->boolean('email_enabled'),
            'outreach_alerts' => $request->boolean('outreach_alerts'),
            'expiry_alerts' => $request->boolean('expiry_alerts'),
            'eligibility_alerts' => $request->boolean('eligibility_alerts'),
            'emergency_override' => $request->boolean('emergency_override'),
        ]);

        return redirect()->route('notifications.index')
            ->with('success', 'Notification preferences updated successfully.');
    }

    /**
     * Dispatch a test alert to verify in-app delivery, email dispatch, and audit logging.
     */
    public function sendTest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => 'required|string|in:outreach,expiry,eligibility,emergency,system',
            'severity' => 'required|string|in:info,warning,critical',
            'title' => 'nullable|string|max:160',
            'message' => 'nullable|string|max:500',
        ]);

        $title = $validated['title'] ?: 'LifePulse System Alert Verification';
        $message = $validated['message'] ?: 'This is a live test dispatch verifying your in-app inbox, email alert preference, and audit logging.';

        $this->dispatcher->dispatch(
            recipient: $request->user(),
            title: $title,
            message: $message,
            category: $validated['category'],
            severity: $validated['severity'],
            actionUrl: route('dashboard'),
            actionLabel: 'Open Dashboard',
        );

        return redirect()->route('notifications.index')
            ->with('success', 'Alert dispatch executed. Check your inbox and delivery audit log below.');
    }

    /**
     * Delete a notification from the user's inbox.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $notification = UserNotification::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $notification->delete();

        return redirect()->route('notifications.index')
            ->with('success', 'Notification deleted.');
    }
}
