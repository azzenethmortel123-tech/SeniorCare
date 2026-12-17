{{--
    Valid ID at registration: kind (Primary / Secondary), front and back; a secondary ID asks for a second one.
    Optional: $field (wrapper class, default "form-group"), $control (input/select class), $hint (small text class),
    $camera (true on the senior's own registration: the ID is photographed with the camera and checked; no PDF),
    $oscaOnly (an OSCA member not in the list yet: only the OSCA ID card, front and back; its number is read from the card).
--}}
@php
    $field = $field ?? 'form-group';
    $control = $control ?? '';
    $hint = $hint ?? 'text-muted';
    $camera = (bool) ($camera ?? false);
    $accept = $camera ? 'image/jpeg,image/png' : 'image/*,application/pdf';
    $docs = \App\Services\RequirementDocuments::class;
    $optionsFor = function (array $groups, ?string $selected) use ($docs) {
        $html = '';
        foreach ($groups as $label => $types) {
            $html .= '<optgroup label="' . e($label) . '">';
            foreach ($types as $type) {
                $html .= '<option value="' . e($type) . '" data-one-sided="' . (in_array($type, $docs::ONE_SIDED_IDS, true) ? '1' : '0') . '"'
                    . ' data-category="' . $docs::idCategory($type) . '"' . ($selected === $type ? ' selected' : '') . '>' . e($type) . '</option>';
            }
            $html .= '</optgroup>';
        }

        return $html;
    };
    $secondaryGroups = array_slice($docs::idGroups(), 1, null, true);
    $oscaOnly = (bool) ($oscaOnly ?? false);
    $oscaType = \App\Services\SeniorIdentityVerification::OSCA_ID_TYPE;
@endphp
<div class="{{ $field }}">
    <label for="valid_id_type">{{ __('Valid ID type') }} <span class="required-mark">*</span></label>
    @if($oscaOnly)
        {{-- The OSCA ID alone: it is the proof of membership, so no second ID. --}}
        <select name="valid_id_type" id="valid_id_type" class="{{ $control }}" required data-valid-id-type>
            <option value="{{ $oscaType }}" data-one-sided="0" data-category="primary" selected>{{ $oscaType }}</option>
        </select>
        <small class="{{ $hint }} d-block mt-1">Kunan ang harap at likod ng iyong OSCA ID. Babasahin ng system ang OSCA ID number mula sa card.</small>
    @else
    <select name="valid_id_type" id="valid_id_type" class="{{ $control }}" required data-valid-id-type>
        <option value="">{{ __('-- Select --') }}</option>
        {!! $optionsFor($docs::idGroups(), old('valid_id_type')) !!}
    </select>
    <small class="{{ $hint }} d-block mt-1">{{ __('One primary ID is required. Without a primary ID, two secondary IDs.') }}</small>
    @endif
    @error('valid_id_type')<div class="field-error rc-error text-danger small">{{ $message }}</div>@enderror
</div>
{{-- The picture and number of the ID are asked once the kind of ID is chosen. --}}
<p class="{{ $hint }} small mb-2" data-valid-id-choose-first><i class="bi bi-hand-index-thumb me-1"></i>{{ __('Choose the kind of ID first. Then you can take a photo or upload it.') }}</p>
<div class="{{ $field }}" data-valid-id-after-type hidden>
    <label for="valid_id_document"><span data-valid-id-front-label>{{ __('Valid ID (front)') }}</span> <span class="required-mark">*</span></label>
    <input type="file" name="valid_id_document" id="valid_id_document" class="{{ $control }}" accept="{{ $accept }}" @if($camera) data-id-camera="front" @endif required data-valid-id-front>
    <small class="{{ $hint }} d-block mt-1">{{ $camera ? __('Take a picture of the ID with the camera. It is checked right away.') : __('JPG, PNG, or PDF. Max 3 MB.') }}</small>
    @if($camera)
        <small class="{{ $hint }} d-block mt-1"><i class="bi bi-shield-check me-1"></i>{{ __('The picture must be the ID you chose (e.g. a National ID if you chose National ID), and the name and birthday on it must match the form. For a PSA or other certificate, only the name and birthday are checked.') }}</small>
    @endif
    @error('valid_id_document')<div class="field-error rc-error text-danger small">{{ $message }}</div>@enderror
</div>
<div class="{{ $field }}" data-valid-id-after-type hidden>
    @if($oscaOnly)
    <label for="valid_id_number">OSCA ID number <span class="required-mark">*</span></label>
    <input type="text" name="valid_id_number" id="valid_id_number" class="{{ $control }}" value="" maxlength="40" autocomplete="off" readonly
           style="background:var(--os-ivory, #f1f5f9);" placeholder="Binabasa mula sa harap ng OSCA ID" data-valid-id-number data-osca-number>
    <small class="{{ $hint }} d-block mt-1">Ito ang itatalang OSCA ID number mo. Kung mali o walang nabasa, kunan ulit nang malinaw ang harap ng OSCA ID.</small>
    @else
    <label for="valid_id_number">{{ __('ID number') }}</label>
    <input type="text" name="valid_id_number" id="valid_id_number" class="{{ $control }}" value="{{ old('valid_id_number') }}" maxlength="40" autocomplete="off"
           placeholder="{{ $camera ? __('ID number (read from the ID; correct it if wrong)') : __('As printed on the ID') }}" data-valid-id-number>
    <small class="{{ $hint }} d-block mt-1">{{ __('One ID number can be used on one account only.') }}</small>
    @endif
    <input type="hidden" name="valid_id_expiry" value="" data-valid-id-expiry>
    {{-- The Date Issued read from the front of an OSCA ID. --}}
    <input type="hidden" name="valid_id_issued_on" value="" data-valid-id-issued>
    @error('valid_id_number')<div class="field-error rc-error text-danger small">{{ $message }}</div>@enderror
</div>
<div class="{{ $field }}" data-valid-id-back-wrap hidden>
    <label for="valid_id_back">{{ __('Valid ID (back)') }} <span class="required-mark">*</span></label>
    <input type="file" name="valid_id_back" id="valid_id_back" class="{{ $control }}" accept="{{ $accept }}" @if($camera) data-id-camera="back" @endif data-valid-id-back>
    <small class="{{ $hint }} d-block mt-1">{{ __('Not needed for a PDF with both sides, or for a paper or booklet ID.') }}</small>
    @error('valid_id_back')<div class="field-error rc-error text-danger small">{{ $message }}</div>@enderror
</div>

{{-- Second secondary ID: shown only when the first one is a secondary ID. --}}
<div class="valid-id-second" data-valid-id-second hidden>
    <p class="valid-id-second-note"><i class="bi bi-info-circle me-1"></i> {!! __('You chose a secondary ID. Upload <strong>one more secondary ID</strong>.') !!}</p>
    <div class="{{ $field }}">
        <label for="valid_id_type_2">{{ __('Second secondary ID') }} <span class="required-mark">*</span></label>
        <select name="valid_id_type_2" id="valid_id_type_2" class="{{ $control }}" data-valid-id-type-2>
            <option value="">{{ __('-- Select --') }}</option>
            {!! $optionsFor($secondaryGroups, old('valid_id_type_2')) !!}
        </select>
        @error('valid_id_type_2')<div class="field-error rc-error text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="{{ $field }}" data-valid-id-after-type-2 hidden>
        <label for="valid_id_document_2"><span data-valid-id-front-label-2>{{ __('Second ID (front)') }}</span> <span class="required-mark">*</span></label>
        <input type="file" name="valid_id_document_2" id="valid_id_document_2" class="{{ $control }}" accept="{{ $accept }}" @if($camera) data-id-camera="front" @endif data-valid-id-front-2>
        @error('valid_id_document_2')<div class="field-error rc-error text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="{{ $field }}" data-valid-id-after-type-2 hidden>
        <label for="valid_id_number_2">{{ __('Second ID number') }}</label>
        <input type="text" name="valid_id_number_2" id="valid_id_number_2" class="{{ $control }}" value="{{ old('valid_id_number_2') }}" maxlength="40" autocomplete="off"
               placeholder="{{ $camera ? __('ID number (read from the ID; correct it if wrong)') : __('As printed on the ID') }}" data-valid-id-number-2>
        <small class="{{ $hint }} d-block mt-1">{{ __('One ID number can be used on one account only.') }}</small>
        <input type="hidden" name="valid_id_expiry_2" value="" data-valid-id-expiry-2>
        @error('valid_id_number_2')<div class="field-error rc-error text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="{{ $field }}" data-valid-id-back-wrap-2 hidden>
        <label for="valid_id_back_2">{{ __('Second ID (back)') }} <span class="required-mark">*</span></label>
        <input type="file" name="valid_id_back_2" id="valid_id_back_2" class="{{ $control }}" accept="{{ $accept }}" @if($camera) data-id-camera="back" @endif data-valid-id-back-2>
        @error('valid_id_back_2')<div class="field-error rc-error text-danger small">{{ $message }}</div>@enderror
    </div>
</div>
@include('partials.valid_id_sides_script')
@if($camera)
    @once<script src="/assets/js/osca-id-camera.js?v=3" defer></script>@endonce
@endif
