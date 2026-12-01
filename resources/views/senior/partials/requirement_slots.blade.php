{{--
    Requirements of one service, checked first against the senior's saved documents.
    Saved documents that fit a requirement (or its alternative) are picked from the library;
    only what is still missing is asked for. Expects $service, $slug and $documentItems.
--}}
@php
    $plan = \App\Services\RequirementDocuments::plan($service['requirements'] ?? [], (int) session('senior_id'), $documentItems ?? []);
    $slots = $plan['slots'];
    $byIndex = collect($slots)->keyBy('index');
@endphp

<div class="sc-doc-summary">
    @if($plan['reused'])
        <div class="sc-doc-summary-row is-ok">
            <i class="bi bi-folder-check"></i>
            <div><strong>{{ __('Taken from your documents') }}:</strong>
                {{ collect($plan['reused'])->map(fn ($slot) => $slot['short'])->implode(', ') }}
            </div>
        </div>
    @endif
    @if($plan['to_upload'])
        <div class="sc-doc-summary-row is-need">
            <i class="bi bi-upload"></i>
            <div><strong>{{ __('Still to upload') }}:</strong>
                {{ collect($plan['to_upload'])->map(fn ($slot) => $slot['short'])->implode(', ') }}
            </div>
        </div>
    @elseif($plan['reused'])
        <div class="sc-doc-summary-row is-ok"><i class="bi bi-check2-all"></i><div>{{ __('All required documents are in your documents. Check them, then submit.') }}</div></div>
    @endif
</div>
<p class="sc-help mb-2">{{ __('Upload or take a photo of each requirement. Unclear photos are sent back for a retake right away.') }}</p>

<div class="sc-doc-slots">
    @foreach($slots as $slot)
        @php
            $fieldId = 'req-' . $slug . '-' . $slot['index'];
            $options = $slot['options'];
            $coveredBy = $slot['covered_by'] !== null ? $byIndex[$slot['covered_by']] : null;
            $standsInFor = $slot['alternative_to'] !== null ? $byIndex[$slot['alternative_to']] : null;
            $saved = (bool) $options;
            $hidePick = $saved || $coveredBy;
        @endphp
        <div class="sc-doc-group">
            <div class="sc-doc-slot" data-doc-slot data-doc-label="{{ $slot['short'] }}" data-doc-photo="{{ $slot['photo'] ? '1' : '0' }}"
                 data-doc-required="{{ $slot['required'] && !$coveredBy ? '1' : '0' }}" data-doc-index="{{ $slot['index'] }}" data-doc-match="{{ $slot['match'] ? '1' : '0' }}"
                 @if($slot['alternative_to'] !== null) data-doc-alt="{{ $slot['alternative_to'] }}" @endif
                 @if($saved) data-doc-state="ok" @endif
                 @if($coveredBy) data-doc-covered-by="{{ $coveredBy['index'] }}" data-doc-orig-required="{{ $slot['required'] ? '1' : '0' }}" @endif>
                <div class="sc-doc-head">
                    <label for="{{ $fieldId }}">{{ $slot['label'] }}@if($slot['back']) <small class="text-muted">({{ __('front') }})</small>@endif</label>
                    @if($saved)
                        <span class="sc-doc-tag is-saved"><i class="bi bi-folder-check"></i> {{ __('In your documents') }}</span>
                    @elseif($coveredBy)
                        <span class="sc-doc-tag is-saved">{{ __('Covered') }}</span>
                    @else
                        <span class="sc-doc-tag {{ $slot['required'] ? 'is-required' : '' }}">{{ $slot['required'] ? __('Required') : ($standsInFor ? __('If no birth certificate') : __('If it applies')) }}</span>
                    @endif
                </div>
                @if($slot['original'])
                    <p class="sc-doc-original"><i class="bi bi-briefcase"></i> {{ __('Bring the original to the office. The upload is only a copy.') }}</p>
                @endif

                @if($saved)
                    {{-- Pick which saved document goes with this application. --}}
                    <div class="sc-doc-saved" data-doc-saved>
                        @if($standsInFor && !$standsInFor['options'])
                            <p class="sc-doc-note mb-1"><i class="bi bi-arrow-left-right"></i> {{ __('Used in place of') }}: {{ $standsInFor['short'] }}</p>
                        @endif
                        <div class="sc-doc-options" role="radiogroup" aria-label="{{ $slot['short'] }}">
                            @foreach($options as $n => $option)
                                <label class="sc-doc-option">
                                    <input type="radio" name="library_doc[{{ $slot['index'] }}]" value="{{ $option->id }}" data-doc-library @checked($n === 0)>
                                    <span><strong>{{ \App\Services\RequirementDocuments::itemLabel($option) }}</strong>
                                        <small>{{ \Carbon\Carbon::parse($option->uploaded_at ?? $option->created_at ?? now())->format('M d, Y') }}</small></span>
                                    <a href="{{ \App\Services\SeniorFiles::url($option->file_path) }}" target="_blank" rel="noopener" class="sc-doc-view">{{ __('View') }}</a>
                                </label>
                            @endforeach
                        </div>
                        <button type="button" class="sc-btn outline small mt-1" data-doc-replace><i class="bi bi-upload"></i> {{ __('Upload a new one instead') }}</button>
                    </div>
                @elseif($coveredBy)
                    <div class="sc-doc-saved" data-doc-saved>
                        <p class="sc-doc-note mb-1"><i class="bi bi-check2-circle"></i> {{ __('Covered by') }} {{ $coveredBy['short'] }} {{ __('from your documents. No upload needed.') }}</p>
                        <button type="button" class="sc-btn outline small" data-doc-replace><i class="bi bi-upload"></i> {{ __('Upload it anyway') }}</button>
                    </div>
                @endif

                <div class="sc-doc-pick" @if($hidePick) hidden @endif data-doc-pick>
                    <button type="button" class="sc-btn small" data-doc-camera-btn><i class="bi bi-camera"></i> {{ __('Take a photo') }}</button>
                    <input type="file" accept="image/*" capture="environment" class="visually-hidden" tabindex="-1" aria-hidden="true" data-doc-camera>
                    <label class="sc-btn outline small" for="{{ $fieldId }}"><i class="bi bi-upload"></i> {{ __('Upload file') }}</label>
                    <input type="file" id="{{ $fieldId }}" name="requirement_files[{{ $slot['index'] }}]" accept=".pdf,.jpg,.jpeg,.png,image/*" class="visually-hidden" data-doc-input>
                    <input type="hidden" name="requirement_quality[{{ $slot['index'] }}]" value="" data-doc-quality>
                </div>
                <div class="sc-doc-status is-idle" data-doc-status role="status" aria-live="polite" @if($hidePick) hidden @endif></div>
                <img alt="" class="sc-doc-preview" data-doc-preview hidden>
            </div>

            @if($slot['back'])
                {{-- The back is needed only with a new front upload; a saved card brings its own back. --}}
                <div class="sc-doc-slot is-back" data-doc-slot data-doc-side="back" data-doc-label="{{ $slot['short'] }} ({{ __('back') }})"
                     data-doc-required="0" data-doc-back-required="{{ $slot['back_required'] ? '1' : '0' }}" data-doc-back-of="{{ $slot['index'] }}"
                     @if($hidePick) hidden @endif>
                    <div class="sc-doc-head">
                        <label for="{{ $fieldId }}-back">{{ __('Back of the card') }}</label>
                        <span class="sc-doc-tag {{ $slot['back_required'] ? 'is-required' : '' }}">{{ $slot['back_required'] ? __('Required') : __('If it is a card') }}</span>
                    </div>
                    <div class="sc-doc-pick" data-doc-pick>
                        <button type="button" class="sc-btn small" data-doc-camera-btn><i class="bi bi-camera"></i> {{ __('Take a photo') }}</button>
                        <input type="file" accept="image/*" capture="environment" class="visually-hidden" tabindex="-1" aria-hidden="true" data-doc-camera>
                        <label class="sc-btn outline small" for="{{ $fieldId }}-back"><i class="bi bi-upload"></i> {{ __('Upload file') }}</label>
                        <input type="file" id="{{ $fieldId }}-back" name="requirement_backs[{{ $slot['index'] }}]" accept=".pdf,.jpg,.jpeg,.png,image/*" class="visually-hidden" data-doc-input>
                    </div>
                    <div class="sc-doc-status is-idle" data-doc-status role="status" aria-live="polite"></div>
                    <img alt="" class="sc-doc-preview" data-doc-preview hidden>
                </div>
            @endif
        </div>
    @endforeach
</div>
<p class="sc-help mt-2 mb-0">{{ __('PDF, JPG or PNG, up to 10 MB each. Your valid ID, birth certificate and ID pictures are saved to your documents so you do not upload them again next time.') }}</p>
