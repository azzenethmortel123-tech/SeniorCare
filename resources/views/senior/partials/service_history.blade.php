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
                            $tone = $latest->to_step_status === 'Rejected' ? 'tone-red' : (in_array($latest->to_step_status, ['Ready for Pickup', 'Claimed'], true) ? '' : 'tone-teal');
                        @endphp
                        <tr>
                            <td data-label="{{ __('Service') }}"><strong>{{ $latest->service_name }}</strong><small class="d-block text-muted">{{ $logs->count() }} {{ __('updates') }}</small></td>
                            <td data-label="{{ __('Latest status') }}"><span class="sc-pill {{ $tone }}">{{ __($latest->to_step_status) }}</span></td>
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
                    </div>
                    <div class="sc-dialog-body">
                        <ol class="sc-timeline">
                            @foreach($logs->sortByDesc('created_at') as $log)
                                <li>
                                    <strong>{{ $log->from_step_status ? __($log->from_step_status) . ' → ' : '' }}{{ __($log->to_step_status) }}</strong>
                                    @if(!empty($log->note))<div>{{ $log->note }}</div>@endif
                                    <small>{{ \Carbon\Carbon::parse($log->created_at)->format('M d, Y g:i A') }}</small>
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
        <div class="sc-empty"><i class="bi bi-clock-history"></i>{{ __('No service history yet.') }}</div>
    @endif
</section>
