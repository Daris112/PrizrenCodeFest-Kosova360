@props(['status' => 'info'])

@php
    $policeStatuses = [
        'submitted' => 'pending',
        'received' => 'pending',
        'under_review' => 'in-progress',
        'additional_information_requested' => 'pending',
        'referred_to_authorized_department' => 'in-progress',
        'closed' => 'completed',
        'community_submitted' => 'pending',
        'community_received' => 'pending',
        'municipal_review' => 'in-progress',
        'assigned_to_department' => 'in-progress',
        'work_scheduled' => 'pending',
        'community_in_progress' => 'in-progress',
        'community_resolved' => 'resolved',
        'community_closed' => 'completed',
        'community_rejected' => 'rejected',
        'issued' => 'pending',
        'not_sent' => 'pending',
        'sent_to_address' => 'completed',
        'under_review' => 'in-progress',
        'disputed' => 'urgent',
        'cancelled' => 'rejected',
        'resolved' => 'resolved',
    ];
    $status = $policeStatuses[$status] ?? (in_array($status, ['pending', 'in-progress', 'approved', 'completed', 'resolved', 'rejected', 'urgent', 'info'], true) ? $status : 'info');
@endphp

<span {{ $attributes->class(["pc-status pc-status--{$status}"]) }}>
    <span class="pc-status-dot" aria-hidden="true"></span>
    {{ $slot }}
</span>
