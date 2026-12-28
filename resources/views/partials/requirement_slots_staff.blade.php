{{-- Requirement upload fields when the Barangay or the Encoder applies for a senior. Needs $slots from RequirementDocuments::plan(). --}}
@foreach($slots as $slot)
    @php
        $i = $slot['index'];
        $groups = array_filter(array_map(fn ($types) => array_values(array_intersect($types, \App\Services\RequirementDocuments::acceptedIds($slot))), \App\Services\RequirementDocuments::idGroups()));
        $asksType = $slot['any_id'] || ($slot['kind'] === 'Valid ID' && !$slot['id_type']);
    @endphp
    <fieldset class="ib-slot">
        <legend>{{ $slot['label'] }} <small>{{ $slot['office_original'] ? 'Original, at the office' : ($slot['required'] ? 'Required' : 'If it applies') }}</small></legend>
        @if($slot['office_original'])
            <p>No upload. The senior brings the original to the OSCA Office.</p>
        @else
            @if($slot['options'])
                <label class="form-label" for="saved{{ $i }}">Saved document of the senior</label>
                <select id="saved{{ $i }}" name="library_doc[{{ $i }}]" class="form-select">
                    @foreach($slot['options'] as $option)
                        <option value="{{ $option->id }}">{{ \App\Services\RequirementDocuments::itemLabel($option) }} ({{ \Carbon\Carbon::parse($option->uploaded_at ?? $option->created_at ?? now())->format('M d, Y') }})</option>
                    @endforeach
                    <option value="">Do not use</option>
                </select>
            @elseif($slot['covered_by'] !== null)
                <p>Already covered by another saved document. No upload needed.</p>
            @endif
            <div class="ib-slot-fields">
                @if($asksType)
                    <div>
                        <label class="form-label" for="type{{ $i }}">Kind of ID</label>
                        <select id="type{{ $i }}" name="requirement_id_type[{{ $i }}]" class="form-select">
                            <option value="">Choose if you will upload an ID</option>
                            @foreach($groups as $group => $types)
                                <optgroup label="{{ $group }}">@foreach($types as $type)<option value="{{ $type }}" @selected(old("requirement_id_type.$i") === $type)>{{ $type }}</option>@endforeach</optgroup>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="form-label" for="file{{ $i }}">{{ $slot['options'] || $slot['covered_by'] !== null ? 'Replace with a new file' : 'File' }}{{ $slot['back'] ? ' (front)' : '' }}</label>
                    <input type="file" id="file{{ $i }}" name="requirement_files[{{ $i }}]" class="form-control" accept=".pdf,.jpg,.jpeg,.png,image/*">
                </div>
                @if($slot['back'])
                    <div>
                        <label class="form-label" for="back{{ $i }}">Back of the card</label>
                        <input type="file" id="back{{ $i }}" name="requirement_backs[{{ $i }}]" class="form-control" accept=".pdf,.jpg,.jpeg,.png,image/*">
                    </div>
                @endif
                @if($slot['kind'] === 'Valid ID')
                    <div>
                        <label class="form-label" for="number{{ $i }}">ID number</label>
                        <input type="text" id="number{{ $i }}" name="requirement_id_number[{{ $i }}]" class="form-control" maxlength="40" autocomplete="off" value="{{ old("requirement_id_number.$i") }}">
                    </div>
                @endif
            </div>
            @if($slot['any_id'])
                <details class="ib-more mt-2" @if($errors->has("requirement_second.$i") || $errors->has("requirement_second_type.$i")) open @endif>
                    <summary>Add a second ID (needed if the first is a secondary ID)</summary>
                    <div class="ib-slot-fields">
                        <div>
                            <label class="form-label" for="secondType{{ $i }}">Kind of second ID</label>
                            <select id="secondType{{ $i }}" name="requirement_second_type[{{ $i }}]" class="form-select">
                                <option value="">Choose</option>
                                @foreach($groups as $group => $types)
                                    <optgroup label="{{ $group }}">@foreach($types as $type)<option value="{{ $type }}" @selected(old("requirement_second_type.$i") === $type)>{{ $type }}</option>@endforeach</optgroup>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="second{{ $i }}">File (front)</label>
                            <input type="file" id="second{{ $i }}" name="requirement_second[{{ $i }}]" class="form-control" accept=".pdf,.jpg,.jpeg,.png,image/*">
                        </div>
                        <div>
                            <label class="form-label" for="secondBack{{ $i }}">Back of the second ID (if it is a card)</label>
                            <input type="file" id="secondBack{{ $i }}" name="requirement_second_backs[{{ $i }}]" class="form-control" accept=".pdf,.jpg,.jpeg,.png,image/*">
                        </div>
                    </div>
                </details>
            @endif
        @endif
    </fieldset>
@endforeach
