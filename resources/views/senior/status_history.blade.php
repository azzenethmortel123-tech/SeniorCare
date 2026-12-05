@extends('layouts.senior')

@section('title', __('Status History'))
@section('page_title', __('Status History'))
@section('page_subtitle', __('History of your registration status'))

@section('content')
    @php
        $status = $senior->status ?? 'Pending';
    @endphp

    <section class="sc-card">
        <div class="sc-card-head">
            <h2><i class="bi bi-flag"></i> {{ __('Current Status') }}</h2>
            @include('senior.partials.status_badge', ['status' => $status, 'label' => null])
        </div>
        @if($status === 'Interview' && !empty($senior->interview_at))
            <div class="sc-app-note"><i class="bi bi-calendar-event me-1"></i>{{ __('Interview schedule') }}: <strong>{{ \Carbon\Carbon::parse($senior->interview_at)->format('F d, Y g:i A') }}</strong></div>
        @endif
        @if($status === 'Rejected' && !empty($senior->reject_reason))
            <div class="sc-app-note" style="background: var(--sc-red-soft);"><i class="bi bi-exclamation-triangle me-1"></i>{{ __('Reason for rejection') }}: <strong>{{ $senior->reject_reason }}</strong></div>
        @endif
    </section>

    <section class="sc-card">
        <div class="sc-card-head">
            <h2><i class="bi bi-clock-history"></i> {{ __('Status History') }}</h2>
            <p>{{ __('Every change since your first registration') }}</p>
        </div>
        @if($logs->count())
            <ol class="sc-timeline">
                @foreach($logs as $log)
                    <li>
                        <strong>{{ $log->old_status ? __($log->old_status) : __('New registration') }} → {{ __($log->new_status) }}</strong>
                        @if(!empty($log->reason))<div>{{ $log->reason }}</div>@endif
                        <small>{{ \Carbon\Carbon::parse($log->created_at)->format('M d, Y g:i A') }}</small>
                    </li>
                @endforeach
            </ol>
        @else
            @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-inbox', 'title' => __('No status changes recorded yet.')])
        @endif
    </section>

    <a href="{{ route('senior.dashboard') }}" class="sc-btn outline small"><i class="bi bi-arrow-left"></i> {{ __('Back to Home') }}</a>
@endsection
