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
                    <input type="file" id="file{{ $i }}" name="requirement_files[{{ $i }}]" class="form-control" accept=".pdf,.jpg,.jpeg,.png,image/*" data-camera>
                </div>
                @if($slot['back'])
                    <div>
                        <label class="form-label" for="back{{ $i }}">Back of the card</label>
                        <input type="file" id="back{{ $i }}" name="requirement_backs[{{ $i }}]" class="form-control" accept=".pdf,.jpg,.jpeg,.png,image/*" data-camera>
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
                            <input type="file" id="second{{ $i }}" name="requirement_second[{{ $i }}]" class="form-control" accept=".pdf,.jpg,.jpeg,.png,image/*" data-camera>
                        </div>
                        <div>
                            <label class="form-label" for="secondBack{{ $i }}">Back of the second ID (if it is a card)</label>
                            <input type="file" id="secondBack{{ $i }}" name="requirement_second_backs[{{ $i }}]" class="form-control" accept=".pdf,.jpg,.jpeg,.png,image/*" data-camera>
                        </div>
                    </div>
                </details>
            @endif
        @endif
    </fieldset>
@endforeach
@once
    {{-- "Take a photo": opens the phone camera for a requirement. The picture is made smaller (about 2000 px)
         so it uploads quickly on mobile data, then put in the file field above it. --}}
    <style>
        .req-cam { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 6px; }
        .req-cam .btn { display: inline-flex; gap: 6px; align-items: center; min-height: 40px; font-weight: 700; }
        .req-cam-preview { display: flex; gap: 8px; align-items: center; font-size: .82rem; color: var(--os-text-2, #5c6f60); }
        .req-cam-preview[hidden] { display: none; }
        .req-cam-preview img { width: 56px; height: 56px; border: 1px solid #d6e4d8; border-radius: 6px; object-fit: cover; }
        .req-cam-preview button { padding: 0; border: 0; background: none; color: #b91c1c; font-weight: 700; text-decoration: underline; }
    </style>
    <script>
    (() => {
        const shrink = (file) => new Promise((resolve) => {
            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return resolve(file);
            const img = new Image();
            const url = URL.createObjectURL(file);
            img.onload = () => {
                const scale = Math.min(1, 2000 / Math.max(img.width, img.height));
                if (scale === 1 && file.size < 2.5 * 1024 * 1024) { URL.revokeObjectURL(url); return resolve(file); }
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(img.width * scale);
                canvas.height = Math.round(img.height * scale);
                canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                URL.revokeObjectURL(url);
                canvas.toBlob((blob) => resolve(blob ? new File([blob], (file.name || 'photo').replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file), 'image/jpeg', 0.85);
            };
            img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
            img.src = url;
        });
        const setup = (field) => {
            if (field.dataset.cameraReady) return;
            field.dataset.cameraReady = '1';
            const bar = document.createElement('div');
            bar.className = 'req-cam';
            bar.innerHTML = '<button type="button" class="btn btn-sm btn-success" data-cam-open><i class="bi bi-camera-fill"></i> Take a photo</button>'
                + '<input type="file" accept="image/*" capture="environment" hidden data-cam-input>'
                + '<span class="req-cam-preview" hidden><img alt=""><span data-cam-name></span><button type="button" data-cam-clear>Remove</button></span>';
            field.insertAdjacentElement('afterend', bar);
            const camera = bar.querySelector('[data-cam-input]');
            const preview = bar.querySelector('.req-cam-preview');
            const show = (file) => {
                if (!file) { preview.hidden = true; return; }
                const img = preview.querySelector('img');
                img.hidden = !file.type.startsWith('image/');
                if (!img.hidden) img.src = URL.createObjectURL(file);
                preview.querySelector('[data-cam-name]').textContent = file.name + ' (' + Math.max(1, Math.round(file.size / 1024)) + ' KB)';
                preview.hidden = false;
            };
            bar.querySelector('[data-cam-open]').addEventListener('click', () => camera.click());
            camera.addEventListener('change', async () => {
                const taken = camera.files && camera.files[0];
                if (!taken) return;
                const file = await shrink(taken);
                const list = new DataTransfer();
                list.items.add(file);
                field.files = list.files;
                field.dispatchEvent(new Event('change', { bubbles: true }));
                camera.value = '';
            });
            field.addEventListener('change', () => show(field.files && field.files[0]));
            bar.querySelector('[data-cam-clear]').addEventListener('click', () => {
                field.value = '';
                field.dispatchEvent(new Event('change', { bubbles: true }));
            });
        };
        const run = () => document.querySelectorAll('input[type=file][data-camera]').forEach(setup);
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
    })();
    </script>
@endonce
