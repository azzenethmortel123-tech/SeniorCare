@props(['status' => null, 'label' => null, 'tone' => null])
@php
    // One badge for every status in the system. The colour comes from what the status
    // means, so "Approved" looks the same on every page. Pass :tone to override.
    $text = trim((string) ($label ?? $status ?? ''));
    $key = strtolower(str_replace(['_', '-'], ' ', trim((string) $status)));

    $tones = [
        'success' => ['approved', 'active', 'claimed', 'completed', 'complete', 'present', 'verified',
            'acknowledged', 'released', 'matched', 'eligible', 'accepted', 'done', 'paid', 'sent', 'endorsed'],
        'danger' => ['rejected', 'declined', 'denied', 'cancelled', 'canceled', 'absent', 'no show',
            'deceased', 'invalid', 'failed', 'expired', 'disqualified', 'removed'],
        'warning' => ['pending', 'for review', 'under review', 'reviewed', 'not yet claimed', 'unclaimed',
            'submitted', 'returned', 'needs info', 'follow up', 'for follow up', 'ending soon', 'waiting',
            'on hold', 'for verification', 'unverified', 'pending activation', 'for approval', 'awaiting approval'],
        'info' => ['interview', 'for interview', 'scheduled', 'referred', 'forwarded', 'open', 'new',
            'in progress', 'processing', 'registered', 'read', 'received', 'for release', 'ready for pickup'],
        'neutral' => ['inactive', 'archived', 'closed', 'superseded', 'draft', 'transferred', 'not active'],
    ];

    // Statuses the senior pages already colour keep that colour here too.
    $resolved = $tone ?: \App\Services\SeniorStatusBadge::semantic(trim((string) $status));
    if (! $resolved) {
        foreach ($tones as $name => $words) {
            if (in_array($key, $words, true)) {
                $resolved = $name;
                break;
            }
        }
    }
    $resolved ??= 'neutral';
@endphp
<span {{ $attributes->class(['osca-badge', 'is-'.$resolved]) }}>{{ $text !== '' ? $text : '—' }}</span>
