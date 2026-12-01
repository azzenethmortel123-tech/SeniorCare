{{-- Position picker: the role in the system follows from the position. Needs $selectId and $selected. --}}
@php($positionList = \App\Services\AdminPositions::LIST)
@php($roleLabels = \App\Services\AdminPositions::ROLE_LABELS)
<select id="{{ $selectId }}" name="position" class="form-select" data-position-select required>
    <option value="" disabled {{ $selected ? '' : 'selected' }}>-- Select the position --</option>
    @foreach($positionList as $key => [$label, $role, $note])
        <option value="{{ $key }}" data-role="{{ $roleLabels[$role] }}" data-note="{{ $note }}" {{ $selected === $key ? 'selected' : '' }}>{{ $label }}</option>
    @endforeach
</select>
<div class="small mt-1" data-position-role aria-live="polite"></div>
<small class="text-muted d-block mt-1">Barangay Admin and Senior accounts are created in their own sections, not here.</small>

@once
<script>
    (function () {
        function show(select) {
            var box = select.parentElement.querySelector('[data-position-role]');
            var option = select.options[select.selectedIndex];
            if (!box) return;
            if (!option || !option.value) { box.textContent = ''; return; }
            box.innerHTML = '';
            var label = document.createElement('span');
            label.className = 'text-muted';
            label.textContent = 'Role in the system: ';
            var role = document.createElement('strong');
            role.style.color = '#225026';
            role.textContent = option.getAttribute('data-role');
            var note = document.createElement('span');
            note.className = 'text-muted';
            note.textContent = ' - ' + option.getAttribute('data-note');
            box.append(label, role, note);
        }
        function init() {
            document.querySelectorAll('[data-position-select]').forEach(function (select) {
                show(select);
                select.addEventListener('change', function () { show(select); });
            });
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    })();
</script>
@endonce
