{{-- Role of the account, the designation, and the barangay for a
     Barangay Admin. Needs $selectId and $selected; $roles limits the choices (default: all); $designation is the
     current designation. --}}
@php
    $roleChoices = $roles ?? \App\Services\AdminRoles::all();
    $barangayList = in_array('barangay_admin', $roleChoices, true) ? \Illuminate\Support\Facades\DB::table('barangays')->orderBy('name')->get(['id', 'name']) : collect();
@endphp
<div class="row g-2" data-role-picker>
    <div class="col-sm-6">
        <label for="{{ $selectId }}" class="small fw-bold text-muted d-block mb-1">Role</label>
        <select id="{{ $selectId }}" name="role" class="form-select" required data-role-select>
            <option value="" disabled {{ $selected ? '' : 'selected' }}>-- Select the role --</option>
            @foreach(\App\Services\AdminRoles::GROUPS as [$groupLabel, $groupRoles])
                @php $groupRoles = array_values(array_intersect($groupRoles, $roleChoices)); @endphp
                @if($groupRoles)
                    <optgroup label="{{ $groupLabel }}">
                        @foreach($groupRoles as $role)
                            <option value="{{ $role }}" data-note="{{ \App\Services\AdminRoles::ROLES[$role][1] }}" @selected($selected === $role)>{{ \App\Services\AdminRoles::label($role) }}</option>
                        @endforeach
                    </optgroup>
                @endif
            @endforeach
        </select>
        <small class="text-muted d-block mt-1" data-role-note></small>
    </div>
    <div class="col-sm-6">
        <label for="{{ $selectId }}Designation" class="small fw-bold text-muted d-block mb-1">Position / designation <span class="fw-normal">(optional)</span></label>
        <input id="{{ $selectId }}Designation" type="text" name="designation" value="{{ old('designation', $designation ?? '') }}" class="form-control" maxlength="60" placeholder="e.g. Job Order Personnel, Municipal Accountant">
    </div>
    @if($barangayList->isNotEmpty())
        <div class="col-12" data-role-barangay hidden>
            <label for="{{ $selectId }}Barangay" class="small fw-bold text-muted d-block mb-1">Barangay</label>
            <select id="{{ $selectId }}Barangay" name="barangay_id" class="form-select">
                <option value="">-- Select the barangay --</option>
                @foreach($barangayList as $barangay)
                    <option value="{{ $barangay->id }}" @selected((string) old('barangay_id') === (string) $barangay->id)>{{ $barangay->name }}</option>
                @endforeach
            </select>
            <small class="text-muted d-block mt-1">A barangay has one Barangay Admin. Saving archives the current one of that barangay.</small>
        </div>
    @endif
</div>

@once
<script>
    (function () {
        function sync(picker) {
            var select = picker.querySelector('[data-role-select]');
            var option = select.options[select.selectedIndex];
            var note = picker.querySelector('[data-role-note]');
            var barangay = picker.querySelector('[data-role-barangay]');
            note.textContent = option && option.value ? option.getAttribute('data-note') : '';
            if (barangay) {
                var isBarangay = select.value === 'barangay_admin';
                barangay.hidden = !isBarangay;
                barangay.querySelector('select').required = isBarangay;
            }
        }
        function init() {
            document.querySelectorAll('[data-role-picker]').forEach(function (picker) {
                sync(picker);
                picker.querySelector('[data-role-select]').addEventListener('change', function () { sync(picker); });
            });
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    })();
</script>
@endonce
