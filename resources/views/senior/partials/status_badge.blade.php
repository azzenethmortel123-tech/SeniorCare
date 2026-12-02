{{-- Status badge: same colour and icon for a status on every senior page. Needs $status; optional $label. --}}
@php([$badgeTone, $badgeIcon] = \App\Services\SeniorStatusBadge::for($status ?? null))
<span class="sc-pill {{ $badgeTone }}"><i class="bi {{ $badgeIcon }}" aria-hidden="true"></i> {{ $label ?? __($status ?? 'Pending') }}</span>
