{{-- Service history grouped per application: one table row each, full timeline in a pop-up.
     Needs $applicationHistory (status logs joined with service_name), optional $historyTitle. --}}
@php
    $historyGroups = collect($applicationHistory)->groupBy('application_id');
@endphp

<section class="sc-card">
    <div class="sc-card-head">
        <h2><i class="bi bi-clock-history"></i> {{ $historyTitle ?? __('Service history') }}</h2>
        <span class="sc-pill tone-slate">{{ $historyGroups->count() }} {{ __('services') }}</span>
    </div>

    @if($historyGroups->count())
        <div class="sc-table-wrap">
            <table class="sc-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Service') }}</th>
                        <th scope="col">{{ __('Latest status') }}</th>
                        <th scope="col">{{ __('Last update') }}</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">{{ __('Action') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($historyGroups as $applicationId => $logs)
                        @php
                            $latest = $logs->sortByDesc('created_at')->first();
                        @endphp
                        <tr>
                            <td data-label="{{ __('Service') }}"><strong>{{ $latest->service_name }}</strong><small class="d-block text-muted">{{ $logs->count() }} {{ __('updates') }}</small></td>
                            <td data-label="{{ __('Latest status') }}">@include('senior.partials.status_badge', ['status' => $latest->to_step_status, 'label' => null])</td>
                            <td data-label="{{ __('Last update') }}">{{ \Carbon\Carbon::parse($latest->created_at)->format('M d, Y') }}</td>
                            <td class="text-end"><button type="button" class="sc-btn outline small" data-sc-open="historyDialog-{{ $applicationId }}"><i class="bi bi-eye"></i> {{ __('View') }}</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @foreach($historyGroups as $applicationId => $logs)
            <dialog class="sc-dialog" id="historyDialog-{{ $applicationId }}" aria-labelledby="historyTitle-{{ $applicationId }}">
                <div class="sc-dialog-box">
                    <div class="sc-dialog-head">
                        <h2 id="historyTitle-{{ $applicationId }}"><i class="bi bi-clock-history text-success me-1"></i>{{ $logs->first()->service_name }}</h2>
                        <small class="d-block text-muted">{{ __('Tracking number') }}: <strong>{{ \App\Services\ApplicationTracking::number((object) ['id' => $applicationId, 'applied_at' => $logs->first()->applied_at ?? null, 'created_at' => $logs->sortBy('created_at')->first()->created_at]) }}</strong></small>
                    </div>
                    <div class="sc-dialog-body">
                        <ol class="sc-timeline">
                            @php $steps = $logs->sortBy('created_at')->values(); @endphp
                            @foreach($steps->reverse() as $index => $log)
                                @php $before = $index > 0 ? $steps[$index - 1] : null; @endphp
                                <li>
                                    <strong>{{ $log->from_step_status ? __($log->from_step_status) . ' → ' : '' }}{{ __($log->to_step_status) }}</strong>
                                    @if(!empty($log->note))<div>{{ $log->note }}</div>@endif
                                    <small>{{ \Carbon\Carbon::parse($log->created_at)->format('M d, Y g:i A') }}@if($before) · {{ __('after') }} {{ \App\Services\ApplicationTracking::duration(\Carbon\Carbon::parse($before->created_at), \Carbon\Carbon::parse($log->created_at)) }}@endif</small>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                    <div class="sc-dialog-foot">
                        <button type="button" class="sc-btn outline small" data-sc-dismiss><i class="bi bi-arrow-left"></i> {{ __('Back') }}</button>
                    </div>
                </div>
            </dialog>
        @endforeach
    @else
        @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-clock-history', 'title' => __('No service history yet.')])
    @endif
</section>
