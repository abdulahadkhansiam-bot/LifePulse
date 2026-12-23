<?php

namespace App\Http\Controllers\Member1_Siam;

use App\Http\Controllers\Controller;

use App\Models\Member1_Siam\Reminder;
use App\Services\Member1_Siam\AuditService;
use App\Services\Member1_Siam\ReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Feature 12 - Reminder schedule.
 *
 * Reminders are created by the ReminderService (called from appointment
 * creation / eligibility recompute flows, or by the reminders:send command).
 * This controller exposes a read-only listing plus a manual cancel action
 * and an admin "trigger now" button that flushes all due reminders.
 */
class ReminderController extends Controller
{
    /**
     * Role-aware listing.
     *  - donor / hospital_staff: their own reminders (all statuses)
     *  - admin: all reminders with filters (status, type, user_id, from, to)
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->role === AppModelsSER::ROLE_ADMIN) {
            $query = Reminder::with('user')->latest();

            if ($status = $request->input('status')) {
                $query->where('status', $status);
            }
            if ($type = $request->input('type')) {
                $query->where('type', $type);
            }
            if ($userId = $request->input('user_id')) {
                $query->where('user_id', $userId);
            }
            if ($from = $request->input('from')) {
                $query->whereDate('scheduled_at', '>=', $from);
            }
            if ($to = $request->input('to')) {
                $query->whereDate('scheduled_at', '<=', $to);
            }

            $reminders = $query->paginate(25)->withQueryString();
        } else {
            // Donor or hospital_staff: their own reminders only.
            $reminders = $user->reminders()
                ->latest()
                ->paginate(25)
                ->withQueryString();
        }

        return view('member1_siam.reminders.index', compact('reminders'));
    }

    /**
     * Show a single reminder. Authorization: reminder.user_id === auth()->id()
     * OR the viewer is an admin.
     */
    public function show(Reminder $reminder): View
    {
        if ($reminder->user_id !== auth()->id() && !auth()->user()->role === AppModelsSER::ROLE_ADMIN) {
            abort(403, 'You do not have access to this reminder.');
        }

        $reminder->load('user');

        return view('member1_siam.reminders.show', ['reminder' => $reminder]);
    }

    /**
     * Cancel a pending reminder. The row is kept (audit history); status flips
     * to 'cancelled'. Manual audit log is written because the Reminder model
     * does not use the Auditable trait.
     */
    public function destroy(Reminder $reminder): RedirectResponse
    {
        if ($reminder->user_id !== auth()->id() && !auth()->user()->role === AppModelsSER::ROLE_ADMIN) {
            abort(403, 'You do not have access to this reminder.');
        }

        if ($reminder->status !== 'pending') {
            return redirect()
                ->route('member1_siam.reminders.show', $reminder)
                ->with('error', 'Only pending reminders can be cancelled.');
        }

        DB::transaction(function () use ($reminder) {
            $reminder->status = 'cancelled';
            $reminder->save();

            app(AuditService::class)->log(
                action: 'reminder.cancel',
                model: $reminder,
                before: ['status' => 'pending'],
                after: ['status' => 'cancelled'],
            );
        });

        return redirect()
            ->route('member1_siam.reminders.index')
            ->with('success', 'Reminder cancelled.');
    }

    /**
     * Admin-only: manually trigger the sendDueReminders sweep outside of the
     * scheduler. Returns the count of reminders actually sent.
     */
    public function triggerNow(Request $request): RedirectResponse
    {
        if ($request->user()->role !== AppModelsSER::ROLE_ADMIN) {
            abort(403, 'Only administrators can trigger reminder delivery.');
        }

        $count = app(ReminderService::class)->sendDueReminders();

        app(AuditService::class)->log(
            action: 'reminder.trigger_now',
            model: Reminder::class,
            before: null,
            after: ['sent_count' => $count],
        );

        return redirect()
            ->route('member1_siam.reminders.index')
            ->with('success', "Sent {$count} reminders.");
    }
}
