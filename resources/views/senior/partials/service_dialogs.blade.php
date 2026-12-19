{{-- Details and Apply pop-ups of every entry in $catalog (Services and Financial Incentives pages). Needs $senior, $documentItems. --}}
    @foreach($catalog as $slug => $service)
        @php $eligible = $service['eligible'] ?? true; @endphp
        <dialog class="sc-dialog" id="serviceDetails-{{ $slug }}" aria-labelledby="serviceDetailsTitle-{{ $slug }}">
            <div class="sc-dialog-box">
                <div class="sc-dialog-head">
                    <h2 id="serviceDetailsTitle-{{ $slug }}"><i class="bi bi-gift text-success me-1"></i>{{ $service['title'] }}</h2>
                    <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="sc-dialog-body">
                    @if(!empty($service['description']))<p>{{ $service['description'] }}</p>@endif
                    <dl class="sc-dl mb-3">
                        <div><dt>{{ __('Office') }}</dt><dd>{{ $service['office'] }}</dd></div>
                        @if(!empty($service['location']))<div><dt>{{ __('Place') }}</dt><dd>{{ $service['location'] }}</dd></div>@endif
                        @if(!empty($service['processing_hours']))<div><dt>{{ __('Processing time') }}</dt><dd>{{ \App\Services\ApplicationDeadlines::label((int) $service['processing_hours']) }}</dd></div>@endif
                        @if(empty($service['program']))
                            <div><dt>{{ __('How often') }}</dt><dd>{{ app()->getLocale() === 'tl' ? (\App\Services\ServiceCatalog::FREQUENCY_TL[$service['claim_frequency'] ?? 'unlimited'] ?? '') : (\App\Services\ServiceCatalog::FREQUENCIES[$service['claim_frequency'] ?? 'unlimited'] ?? '') }}</dd></div>
                            @if(!empty($service['age_label']) && ($service['age_rule'] ?? 'all') !== 'all')<div><dt>{{ __('Age') }}</dt><dd>{{ $service['age_label'] }}</dd></div>@endif
                            @if(!empty($service['availed']['times']))
                                <div><dt>{{ __('You availed it') }}</dt><dd>{{ $service['availed']['times'] }} {{ __('time(s)') }} <span class="text-muted">· {{ __('last') }}: {{ $service['availed']['last'] }}</span></dd></div>
                            @endif
                        @endif
                    </dl>
                    @if(!empty($service['form_name']) && !empty($service['service_id']))
                        <div class="sc-svc-download">
                            <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i>
                            <div>
                                <strong>{{ __('Form for this service') }}</strong>
                                <small>{{ __('Download it, fill it out, and upload it when you apply. You can also bring it to the office.') }}</small>
                            </div>
                            <a href="{{ route('services.form', $service['service_id']) }}" class="sc-btn small" data-no-loader><i class="bi bi-download"></i> {{ __('Download form') }}</a>
                        </div>
                    @endif
                    <strong class="d-block mb-1">{{ __('Requirements') }}</strong>
                    @php
                        $reqNotes = collect($service['requirement_rows'] ?? [])->mapWithKeys(fn ($row) => [trim(((object) $row)->label) => \App\Services\ServiceCatalog::copyNote($row)]);
                        $originals = array_values(array_unique(array_merge(
                            \App\Services\ServiceCatalog::originalsOf($service['requirement_rows'] ?? []),
                            \App\Services\RequirementDocuments::officeOriginals($service['requirements'] ?? [], $service['requirement_rows'] ?? null)
                        )));
                    @endphp
                    <ul class="mb-3">@foreach(collect($service['requirements'])->unique() as $req)<li>{{ $req }}@if($reqNotes->get(trim($req))) <span class="sc-pill {{ str_starts_with($reqNotes->get(trim($req)), 'original') ? 'tone-gold' : 'tone-green' }}">{{ $reqNotes->get(trim($req)) }}</span>@endif</li>@endforeach</ul>
                    @if($originals)
                        <div class="sc-notice mb-2" role="note"><i class="bi bi-building" aria-hidden="true"></i><div>{{ __('Bring the original to the office:') }} <strong>{{ implode(', ', $originals) }}</strong></div></div>
                    @endif
                    @unless($eligible)<p class="sc-help text-danger mb-2">{{ $service['ineligible_reason'] ?? __('Not Eligible') }}</p>@endunless
                    <p class="sc-help mb-0">{{ __('After you apply, bring the documents above to the office. You can follow the status under My Applications on this page.') }}</p>
                </div>
                <div class="sc-dialog-foot">
                    <button type="button" class="sc-btn outline small" data-sc-dismiss>{{ __('Close') }}</button>
                    @if($eligible)<button type="button" class="sc-btn small" data-sc-dismiss data-sc-open="serviceApply-{{ $slug }}"><i class="bi bi-send"></i> {{ __('Apply') }}</button>@endif
                </div>
            </div>
        </dialog>

        @if($eligible)
            <dialog class="sc-dialog" id="serviceApply-{{ $slug }}" aria-labelledby="serviceApplyTitle-{{ $slug }}">
                <form method="POST" action="{{ route(request()->routeIs('senior.incentives') ? 'senior.incentives' : 'senior.services') }}" enctype="multipart/form-data" class="sc-dialog-box" data-doc-form
                      data-person-first="{{ $senior->first_name ?? '' }}" data-person-last="{{ $senior->last_name ?? '' }}" data-person-birthdate="{{ isset($senior->birthdate) ? substr((string) $senior->birthdate, 0, 10) : '' }}">
                    @csrf
                    <input type="hidden" name="service_slug" value="{{ $slug }}">
                    <div class="sc-dialog-head">
                        <h2 id="serviceApplyTitle-{{ $slug }}"><i class="bi bi-send text-success me-1"></i>{{ __('Apply for a Service') }}</h2>
                        <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
                    </div>
                    <div class="sc-dialog-body">
                        <p class="fw-semibold mb-3">{{ $service['title'] }}</p>
                        <span class="sc-label">{{ __('Upload the requirements') }}</span>
                        @include('senior.partials.requirement_slots', ['service' => $service, 'slug' => $slug, 'documentItems' => $documentItems ?? []])
                    </div>
                    <div class="sc-dialog-foot">
                        <button type="button" class="sc-btn outline small" data-sc-dismiss>{{ __('Cancel') }}</button>
                        <button type="submit" name="apply_service" value="1" class="sc-btn small"><i class="bi bi-send"></i> {{ __('Submit Application') }}</button>
                    </div>
                </form>
            </dialog>
        @endif
    @endforeach
