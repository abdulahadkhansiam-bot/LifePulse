@php
    // Map the team's status enum values to Bootstrap badge colors.
    // Handles both Member 1's statuses and the team's statuses (e.g. 'transfused').
    $statusColors = [
        // Blood request
        'open'        => 'warning',
        'partial'     => 'info',
        'fulfilled'   => 'success',
        'expired'     => 'secondary',
        // Blood unit
        'available'   => 'success',
        'reserved'    => 'warning',
        'transfused'  => 'info',     // team's value for "issued"
        'issued'      => 'info',     // Member 1's alias - same color
        'discarded'   => 'dark',
        // Appointment
        'scheduled'   => 'primary',
        'completed'   => 'success',
        'cancelled'   => 'secondary',
        'rescheduled' => 'warning',
        'no_show'     => 'danger',
        // Reminder / donor response
        'pending'     => 'warning',
        'sent'        => 'success',
        'failed'      => 'danger',
        'accepted'    => 'success',
        'declined'    => 'danger',
        // Donor eligibility
        'eligible'                => 'success',
        'temporarily_deferred'    => 'warning',
        'permanently_deferred'    => 'danger',
    ];
@endphp
<span class="badge badge-status text-bg-{{ $statusColors[$status] ?? 'secondary' }}">
    {{ ucfirst(str_replace('_', ' ', $status)) }}
</span>
