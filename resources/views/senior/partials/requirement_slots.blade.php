{{--
    Requirements of one service, checked first against the senior's saved documents.
    Saved documents that fit a requirement (or its alternative) are picked from the library;
    only what is still missing is asked for. Expects $service, $slug and $documentItems.
--}}
@php
    $plan = \App\Services\RequirementDocuments::plan($service['requirements'] ?? [], (int) session('senior_id'), $documentItems ?? [], $service['requirement_rows'] ?? null);
    $slots = $plan['slots'];
    $byIndex = collect($slots)->keyBy('index');
    $officeOriginals = collect($slots)->where('office_original', true)->values();
    $idGroups = \App\Services\RequirementDocuments::idGroups();
    $secondaryIds = array_merge(\App\Services\RequirementDocuments::SECONDARY_IDS, \App\Services\RequirementDocuments::OTHER_IDS);
    $oneSidedIds = \App\Services\RequirementDocuments::ONE_SIDED_IDS;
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
    @if($officeOriginals->isNotEmpty())
        <div class="sc-doc-summary-row is-office">
            <i class="bi bi-building"></i>
            <div><strong>{{ __('Hand in the original at the office') }}:</strong>
                {{ $officeOriginals->pluck('short')->implode(', ') }}
                <small class="d-block">{{ __('No upload needed. The office marks it received, and your application shows it until then.') }}</small>
            </div>
        </div>
    @endif
</div>
<p class="sc-help mb-2">{{ __('Upload or take a photo of each requirement. Unclear photos are sent back for a retake right away.') }}</p>

<div class="sc-doc-slots">
    @foreach($slots as $slot)
        @if($slot['office_original'])
            {{-- Required original: handed in at the office, followed up there; nothing to upload. --}}
            <div class="sc-doc-group">
                <div class="sc-doc-slot is-office">
                    <div class="sc-doc-head">
                        <span class="fw-semibold">{{ $slot['label'] }}</span>
                        <span class="sc-doc-tag is-office"><i class="bi bi-building"></i> {{ __('Original, at the office') }}</span>
                    </div>
                    <p class="sc-doc-original mb-0"><i class="bi bi-briefcase"></i> {{ __('Bring the original to the office. It is followed up until it is received.') }}</p>
                </div>
            </div>
            @continue
        @endif
        @php
            $fieldId = 'req-' . $slug . '-' . $slot['index'];
            $options = $slot['options'];
            $coveredBy = $slot['covered_by'] !== null ? $byIndex[$slot['covered_by']] : null;
            $standsInFor = $slot['alternative_to'] !== null ? $byIndex[$slot['alternative_to']] : null;
            $saved = (bool) $options;
            $hidePick = $saved || $coveredBy;
            // Only the IDs this service accepts (chosen by the OSCA Head in Add service).
            $accepted = \App\Services\RequirementDocuments::acceptedIds($slot);
            $slotGroups = array_filter(array_map(fn ($types) => array_values(array_intersect($types, $accepted)), $idGroups));
            $slotSecondary = array_values(array_intersect($secondaryIds, $accepted));
            $hasPrimary = (bool) array_intersect(\App\Services\RequirementDocuments::PRIMARY_IDS, $accepted);
            // The kind of ID comes first; the camera and upload buttons show once it is chosen.
            $asksType = $slot['any_id'] || ($slot['kind'] === 'Valid ID' && !$slot['id_type']);
            $askTypeFirst = $asksType;
            // Camera frame: a card lies down (front and back), paper stands up (one whole page).
            $fixedPaper = $slot['id_type'] && in_array($slot['id_type'], $oneSidedIds, true) && $slot['id_type'] !== 'Passport';
            $shape = $slot['photo'] || $slot['kind'] === 'OSCA ID' || ($slot['back'] && !$fixedPaper) || $slot['id_type'] === 'Passport' ? 'card' : 'page';
        @endphp
        <div class="sc-doc-group">
            <div class="sc-doc-slot" data-doc-slot data-doc-label="{{ $slot['short'] }}" data-doc-photo="{{ $slot['photo'] ? '1' : '0' }}" data-doc-shape="{{ $shape }}" data-doc-card-name="{{ $slot['id_type'] ?: $slot['short'] }}"
                 data-doc-required="{{ $slot['required'] && !$coveredBy ? '1' : '0' }}" data-doc-index="{{ $slot['index'] }}" data-doc-match="{{ $slot['match'] ? '1' : '0' }}"
                 @if($slot['alternative_to'] !== null) data-doc-alt="{{ $slot['alternative_to'] }}" @endif
                 @if($slot['id_type']) data-doc-id-kind="{{ $slot['id_type'] }}" @endif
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
                @if($slot['id_type'])
                    <p class="sc-doc-note mb-1"><i class="bi bi-person-vcard"></i> {{ __('Only this ID is accepted') }}: <strong>{{ $slot['id_type'] }}</strong></p>
                @elseif($slot['any_id'])
                    <p class="sc-doc-note mb-1"><i class="bi bi-person-vcard"></i>
                        @if(!$slotSecondary) {{ __('One ID from the list.') }}
                        @elseif(!$hasPrimary) {{ __('Two different IDs from the list.') }}
                        @else {{ __('One primary ID, or two different secondary IDs.') }}
                        @endif
                    </p>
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
                                    {{-- A card shows both sides, like My Documents; a pair of secondary IDs shows the second one too. --}}
                                    <span class="sc-doc-views">
                                        <a href="{{ \App\Services\SeniorFiles::url($option->file_path) }}" target="_blank" rel="noopener" class="sc-doc-view">{{ !empty($option->back_path) ? __('Front side') : __('View') }}</a>
                                        @if(!empty($option->back_path))
                                            <a href="{{ \App\Services\SeniorFiles::url($option->back_path) }}" target="_blank" rel="noopener" class="sc-doc-view">{{ __('Back side') }}</a>
                                        @endif
                                        @if(!empty($option->second))
                                            <a href="{{ \App\Services\SeniorFiles::url($option->second->file_path) }}" target="_blank" rel="noopener" class="sc-doc-view">{{ __('2nd ID') }}</a>
                                            @if(!empty($option->second->back_path))
                                                <a href="{{ \App\Services\SeniorFiles::url($option->second->back_path) }}" target="_blank" rel="noopener" class="sc-doc-view">{{ __('2nd ID, back') }}</a>
                                            @endif
                                        @endif
                                    </span>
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
                    @if($asksType)
                        {{-- 1. Which ID: only the accepted ones. A secondary ID asks for a second one below. --}}
                        <select name="requirement_id_type[{{ $slot['index'] }}]" class="form-select form-select-sm" data-doc-id-type
                                @unless($slot['any_id']) data-doc-id-optional @endunless
                                data-doc-secondary='@json($slot['any_id'] ? $slotSecondary : [])' data-doc-one-sided='@json($oneSidedIds)' aria-label="{{ __('What ID is this?') }}">
                            <option value="">{{ $slot['any_id'] ? __('Choose your ID first') : __('Choose first: what document or ID is this?') }}</option>
                            @foreach($slot['any_id'] ? $slotGroups : $idGroups as $group => $types)
                                <optgroup label="{{ __($group) }}">
                                    @foreach($types as $type)<option value="{{ $type }}">{{ $type }}</option>@endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    @endif
                    {{-- 2. Then the picture: camera or a file. --}}
                    <div class="sc-doc-buttons" data-doc-buttons @if($askTypeFirst) data-doc-after-type hidden @endif>
                        <button type="button" class="sc-btn small" data-doc-camera-btn><i class="bi bi-camera"></i> {{ __('Take a photo') }}</button>
                        <input type="file" accept="image/*" capture="environment" class="visually-hidden" tabindex="-1" aria-hidden="true" data-doc-camera>
                        <label class="sc-btn outline small" for="{{ $fieldId }}"><i class="bi bi-upload"></i> {{ __('Upload file') }}</label>
                        <input type="file" id="{{ $fieldId }}" name="requirement_files[{{ $slot['index'] }}]" accept=".pdf,.jpg,.jpeg,.png,image/*" class="visually-hidden" data-doc-input>
                    </div>
                    <input type="hidden" name="requirement_quality[{{ $slot['index'] }}]" value="" data-doc-quality>
                    @if($slot['kind'] === 'Valid ID')
                        {{-- Read from the ID by the check; the senior corrects it if wrong. One ID number, one account. --}}
                        <input type="text" name="requirement_id_number[{{ $slot['index'] }}]" class="form-control form-control-sm" maxlength="40" autocomplete="off"
                               placeholder="{{ __('ID number (read from the ID; correct it if wrong)') }}" aria-label="{{ __('ID number') }}" data-doc-id-number
                               @if($askTypeFirst) data-doc-after-type hidden @endif>
                        <input type="hidden" name="requirement_id_expiry[{{ $slot['index'] }}]" value="" data-doc-id-expiry>
                    @endif
                </div>
                <div class="sc-doc-status is-idle" data-doc-status role="status" aria-live="polite" @if($hidePick) hidden @endif></div>
                <img alt="" class="sc-doc-preview" data-doc-preview hidden>
            </div>

            @if($slot['any_id'])
                {{-- Second secondary ID: shown when the uploaded ID is a secondary one. --}}
                <div class="sc-doc-slot is-back" data-doc-slot data-doc-second-of="{{ $slot['index'] }}" data-doc-index="{{ $slot['index'] }}s" data-doc-label="{{ $slot['short'] }} ({{ __('second ID') }})"
                     data-doc-required="1" data-doc-match="1" data-doc-photo="0" data-doc-shape="card" hidden>
                    <div class="sc-doc-head">
                        <label for="{{ $fieldId }}-second">{{ __('Second secondary ID') }}</label>
                        <span class="sc-doc-tag is-required">{{ __('Required') }}</span>
                    </div>
                    <div class="sc-doc-pick" data-doc-pick>
                        <select name="requirement_second_type[{{ $slot['index'] }}]" class="form-select form-select-sm" data-doc-second-type data-doc-one-sided='@json($oneSidedIds)' aria-label="{{ __('What ID is this?') }}">
                            <option value="">{{ __('Choose your second ID') }}</option>
                            @foreach($slotSecondary as $type)<option value="{{ $type }}">{{ $type }}</option>@endforeach
                        </select>
                        <div class="sc-doc-buttons" data-doc-buttons data-doc-after-type hidden>
                            <button type="button" class="sc-btn small" data-doc-camera-btn><i class="bi bi-camera"></i> {{ __('Take a photo') }}</button>
                            <input type="file" accept="image/*" capture="environment" class="visually-hidden" tabindex="-1" aria-hidden="true" data-doc-camera>
                            <label class="sc-btn outline small" for="{{ $fieldId }}-second"><i class="bi bi-upload"></i> {{ __('Upload file') }}</label>
                            <input type="file" id="{{ $fieldId }}-second" name="requirement_second[{{ $slot['index'] }}]" accept=".pdf,.jpg,.jpeg,.png,image/*" class="visually-hidden" data-doc-input>
                        </div>
                        <input type="text" name="requirement_second_number[{{ $slot['index'] }}]" class="form-control form-control-sm" maxlength="40" autocomplete="off"
                               placeholder="{{ __('ID number (read from the ID; correct it if wrong)') }}" aria-label="{{ __('ID number') }}" data-doc-id-number data-doc-after-type hidden>
                        <input type="hidden" name="requirement_second_expiry[{{ $slot['index'] }}]" value="" data-doc-id-expiry>
                    </div>
                    <div class="sc-doc-status is-idle" data-doc-status role="status" aria-live="polite"></div>
                    <img alt="" class="sc-doc-preview" data-doc-preview hidden>
                </div>
                {{-- Back of the second ID: shown once its kind is chosen, unless it is a paper ID. --}}
                <div class="sc-doc-slot is-back" data-doc-slot data-doc-side="back" data-doc-label="{{ $slot['short'] }} ({{ __('second ID, back') }})" data-doc-card-name="{{ __('second ID') }}"
                     data-doc-required="0" data-doc-back-required="0" data-doc-back-of="{{ $slot['index'] }}s" hidden>
                    <div class="sc-doc-head">
                        <label for="{{ $fieldId }}-second-back">{{ __('Back of the second ID') }}</label>
                        <span class="sc-doc-tag">{{ __('If it is a card') }}</span>
                    </div>
                    <div class="sc-doc-pick sc-doc-buttons" data-doc-pick>
                        <button type="button" class="sc-btn small" data-doc-camera-btn><i class="bi bi-camera"></i> {{ __('Take a photo') }}</button>
                        <input type="file" accept="image/*" capture="environment" class="visually-hidden" tabindex="-1" aria-hidden="true" data-doc-camera>
                        <label class="sc-btn outline small" for="{{ $fieldId }}-second-back"><i class="bi bi-upload"></i> {{ __('Upload file') }}</label>
                        <input type="file" id="{{ $fieldId }}-second-back" name="requirement_second_backs[{{ $slot['index'] }}]" accept=".pdf,.jpg,.jpeg,.png,image/*" class="visually-hidden" data-doc-input>
                        <input type="hidden" name="requirement_second_back_quality[{{ $slot['index'] }}]" value="" data-doc-quality>
                    </div>
                    <div class="sc-doc-status is-idle" data-doc-status role="status" aria-live="polite"></div>
                    <img alt="" class="sc-doc-preview" data-doc-preview hidden>
                </div>
            @endif

            @if($slot['back'])
                {{-- The back is needed only with a new front upload; a saved card brings its own back. --}}
                <div class="sc-doc-slot is-back" data-doc-slot data-doc-side="back" data-doc-label="{{ $slot['short'] }} ({{ __('back') }})" data-doc-card-name="{{ $slot['id_type'] ?: $slot['short'] }}"
                     data-doc-required="0" data-doc-back-required="{{ $slot['back_required'] ? '1' : '0' }}" data-doc-back-of="{{ $slot['index'] }}"
                     @if($slot['id_type'] && in_array($slot['id_type'], $oneSidedIds, true)) data-doc-never @endif
                     @if($hidePick || $askTypeFirst || ($slot['id_type'] && in_array($slot['id_type'], $oneSidedIds, true))) hidden @endif>
                    <div class="sc-doc-head">
                        <label for="{{ $fieldId }}-back">{{ __('Back of the card') }}</label>
                        <span class="sc-doc-tag {{ $slot['back_required'] ? 'is-required' : '' }}">{{ $slot['back_required'] ? __('Required') : __('If it is a card') }}</span>
                    </div>
                    <div class="sc-doc-pick sc-doc-buttons" data-doc-pick>
                        <button type="button" class="sc-btn small" data-doc-camera-btn><i class="bi bi-camera"></i> {{ __('Take a photo') }}</button>
                        <input type="file" accept="image/*" capture="environment" class="visually-hidden" tabindex="-1" aria-hidden="true" data-doc-camera>
                        <label class="sc-btn outline small" for="{{ $fieldId }}-back"><i class="bi bi-upload"></i> {{ __('Upload file') }}</label>
                        <input type="file" id="{{ $fieldId }}-back" name="requirement_backs[{{ $slot['index'] }}]" accept=".pdf,.jpg,.jpeg,.png,image/*" class="visually-hidden" data-doc-input>
                        <input type="hidden" name="requirement_back_quality[{{ $slot['index'] }}]" value="" data-doc-quality>
                    </div>
                    <div class="sc-doc-status is-idle" data-doc-status role="status" aria-live="polite"></div>
                    <img alt="" class="sc-doc-preview" data-doc-preview hidden>
                </div>
            @endif
        </div>
    @endforeach
</div>
<p class="sc-help mt-2 mb-0">{{ __('PDF, JPG or PNG, up to 10 MB each. Your valid ID, birth certificate and ID pictures are saved to your documents so you do not upload them again next time. A Barangay Residency is never reused: bring a new one with the dry seal.') }}</p>

@once
<script>
// ID first, then the picture: the camera and upload buttons (and the back of the card) show once the kind of ID is
// chosen. A paper ID (one side) has no back to take.
document.addEventListener('change', event => {
    const select = event.target.closest('[data-doc-id-type], [data-doc-second-type]');
    if (!select) return;
    const slot = select.closest('[data-doc-slot]');
    slot.querySelectorAll('[data-doc-after-type]').forEach(el => { el.hidden = !select.value; });
    // The chosen ID names the camera ("Harap: UMID") and decides the frame: card lying down or paper standing up.
    const oneSided = JSON.parse((slot.querySelector('[data-doc-id-type]') || select).dataset.docOneSided || '[]');
    const paper = !!select.value && oneSided.includes(select.value) && select.value !== 'Passport';
    if (select.value) { slot.dataset.docCardName = select.value; slot.dataset.docShape = paper ? 'page' : 'card'; }
    // The first ID's back, or the second ID's back (its slot index ends with "s").
    const back = slot.dataset.docIndex === undefined ? null : document.querySelector('[data-doc-back-of="' + slot.dataset.docIndex + '"]');
    if (back && !back.hasAttribute('data-doc-never')) {
        back.dataset.docCardName = select.value || back.dataset.docCardName;
        back.hidden = !select.value || oneSided.includes(select.value) || slot.querySelector('[data-doc-pick]').hidden;
    }
});
</script>
<style>
    .sc-doc-summary-row.is-office { border-color: #e6c98a; background: #fff8e6; color: #6b4e10; }
    .sc-doc-slot.is-office { border-style: dashed; background: #fffaf0; }
    .sc-doc-tag.is-office { background: #f3e2b5; color: #6b4e10; }
</style>
@endonce
