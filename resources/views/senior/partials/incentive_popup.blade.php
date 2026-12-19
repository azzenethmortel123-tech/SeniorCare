{{-- Tells a senior about the incentives they can apply for. Shown once per login.
     Needs $incentivePopup (from SeniorIncentives::popupFor). --}}
<dialog class="sc-dialog" id="seniorIncentivePopup" aria-labelledby="seniorIncentiveTitle">
    <div class="sc-dialog-box">
        <div class="sc-dialog-head">
            <h2 id="seniorIncentiveTitle"><i class="bi bi-gift text-success me-1"></i>{{ $incentivePopup['is_birthday'] ? __('Happy Birthday!') : __('You have an incentive to claim') }}</h2>
            <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="sc-dialog-body">
            <p class="mb-2">{{ __('You can apply for these one-time incentives:') }}</p>
            <ul class="sc-incentive-list">
                @foreach($incentivePopup['items'] as $item)
                    <li>
                        <span>{{ $item['label'] }} <small>· {{ __('Age') }} {{ $item['bracket'] }}@if($item['upcoming']) · {{ __('apply before your birthday') }}@endif</small></span>
                        <strong>{{ $item['amount'] }}</strong>
                    </li>
                @endforeach
            </ul>
            <p class="sc-help mb-0">{{ __('Press Apply to see the requirements and upload them.') }}</p>
        </div>
        <div class="sc-dialog-foot">
            <button type="button" class="sc-btn outline small" data-sc-dismiss>{{ __('Later') }}</button>
            <a href="{{ count($incentivePopup['items']) === 1 ? route('senior.incentives', ['apply' => $incentivePopup['items'][0]['slug']]) : route('senior.incentives') }}" class="sc-btn small" autofocus><i class="bi bi-send"></i> {{ __('Apply') }}</a>
        </div>
    </div>
</dialog>
<style>
    .sc-incentive-list { margin: 0 0 12px; padding: 0; border: 1px solid var(--sc-line); border-radius: 4px; list-style: none; }
    .sc-incentive-list li { display: flex; gap: 10px; align-items: center; justify-content: space-between; padding: 9px 12px; border-bottom: 1px solid var(--sc-line); }
    .sc-incentive-list li:last-child { border-bottom: 0; }
    .sc-incentive-list small { color: var(--sc-muted); }
    .sc-incentive-list strong { color: var(--sc-green-dark); white-space: nowrap; }
</style>
<script>
    document.getElementById('seniorIncentivePopup').showModal();
</script>
