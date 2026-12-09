{{-- Role of the account, the OSCA member who uses it, and the name and barangay of a Barangay Admin.
     Needs $selectId and $selected; $roles limits the choices (default: all); $memberId is the member of the account
     being edited. Office accounts are made only for OSCA members (About OSCA Members); the member's position decides
     the role: OSCA Head, Federation President, or Encoder / System Admin for an Assistant Secretary or Job Order. --}}
@php
    $roleChoices = $roles ?? \App\Services\AdminRoles::all();
    $withBarangay = in_array('barangay_admin', $roleChoices, true);
    // Each barangay with its representative: the current Barangay Admin, or the name kept in About OSCA Members.
    $barangayList = $withBarangay
        ? \Illuminate\Support\Facades\DB::table('barangays')
            ->leftJoin('barangay_admin_accounts as current_admin', function ($join) {
                $join->on('current_admin.barangay_id', '=', 'barangays.id')
                    ->where('current_admin.role', 'barangay_admin')
                    ->where('current_admin.status', 'Active')
                    ->whereNull('current_admin.archived_at');
            })
            ->leftJoin('osca_members as representative', function ($join) {
                $join->on('representative.barangay_id', '=', 'barangays.id')
                    ->where('representative.group_key', 'barangay')
                    ->whereNull('representative.archived_at');
            })
            ->orderBy('barangays.name')
            ->get(['barangays.id', 'barangays.name', 'current_admin.brgy_staff_name as admin_name', 'current_admin.username as admin_username', 'representative.member_name as representative_name'])
            ->unique('id')
        : collect();
    $linkedMembers = \App\Services\OscaPositions::ready();
    $memberChoices = $linkedMembers ? \App\Services\OscaPositions::membersForAccounts($memberId ?? null) : collect();
    $chosenMember = (string) old('osca_member_id', $memberId ?? '');
    $switchOn = (bool) old('can_switch', $canSwitch ?? false);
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

    @if($linkedMembers)
        <div class="col-sm-6" data-role-member>
            <label for="{{ $selectId }}Member" class="small fw-bold text-muted d-block mb-1">OSCA member</label>
            <select id="{{ $selectId }}Member" name="osca_member_id" class="form-select" data-role-member-select>
                <option value="">-- Choose the member --</option>
                @foreach($memberChoices as $member)
                    <option value="{{ $member->id }}" data-roles="{{ implode(' ', $member->roles) }}" @selected($chosenMember === (string) $member->id)>
                        {{ $member->member_name }} · {{ $member->position_label }}
                    </option>
                @endforeach
            </select>
            <small class="text-muted d-block mt-1" data-role-member-note>
                Only OSCA members without an account are listed.
                <a href="{{ route('admin.system.osca_members') }}">Add a member</a>
            </small>
        </div>
    @endif

    {{-- Encoder <-> System Admin: one account, switched from the profile box with the password. --}}
    <div class="col-12" data-role-switch hidden>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="{{ $selectId }}Switch" name="can_switch" value="1" @checked($switchOn)>
            <label class="form-check-label small" for="{{ $selectId }}Switch">
                Can also switch to <strong data-role-switch-label>System Admin</strong>
            </label>
        </div>
        <small class="text-muted d-block">The same account, password and PIN. They switch from their profile box by typing their password.</small>
    </div>

    @if($barangayList->isNotEmpty())
        <div class="col-12" data-role-barangay hidden>
            <label for="{{ $selectId }}Barangay" class="small fw-bold text-muted d-block mb-1">Barangay</label>
            <select id="{{ $selectId }}Barangay" name="barangay_id" class="form-select">
                <option value="">-- Select the barangay --</option>
                @foreach($barangayList as $barangay)
                    @php $representative = $barangay->admin_name ?: $barangay->representative_name; @endphp
                    <option value="{{ $barangay->id }}" data-representative="{{ $representative }}" data-current-admin="{{ $barangay->admin_name ? $barangay->admin_name . ' (' . $barangay->admin_username . ')' : '' }}" @selected((string) old('barangay_id') === (string) $barangay->id)>
                        {{ $barangay->name }}{{ $representative ? ' · ' . $representative : ' · no representative yet' }}
                    </option>
                @endforeach
            </select>
            <small class="text-muted d-block mt-1" data-role-barangay-note>A barangay has one Barangay Admin. Saving archives the current one of that barangay.</small>
        </div>
    @endif

    @if($withBarangay || !$linkedMembers)
        <div class="col-12" data-role-fullname @if($linkedMembers) hidden @endif>
            <label for="{{ $selectId }}FullName" class="small fw-bold text-muted d-block mb-1">Full Name</label>
            <input id="{{ $selectId }}FullName" type="text" name="full_name" value="{{ old('full_name', $fullName ?? '') }}" class="form-control" maxlength="150" @if(!$linkedMembers) required @endif>
        </div>
    @endif

</div>

@once
<script>
    (function () {
        var NOTE = 'Only OSCA members without an account are listed. ';
        var SWITCHES = @json(\App\Services\AdminRoles::SWITCHES);
        var LABELS = @json(collect(\App\Services\AdminRoles::ROLES)->map(fn ($role) => $role[0]));
        function syncSwitch(picker, role) {
            var box = picker.querySelector('[data-role-switch]');
            if (!box) return;
            var other = SWITCHES[role];
            var memberSelect = picker.querySelector('[data-role-member-select]');
            var chosen = memberSelect && memberSelect.options[memberSelect.selectedIndex];
            var memberRoles = chosen && chosen.value ? (chosen.getAttribute('data-roles') || '').split(' ') : null;
            var allowed = Boolean(other) && (!memberRoles || memberRoles.indexOf(other) !== -1);
            box.hidden = !allowed;
            box.querySelector('input').disabled = !allowed;
            if (other) box.querySelector('[data-role-switch-label]').textContent = LABELS[other];
        }
        function sync(picker) {
            var select = picker.querySelector('[data-role-select]');
            var option = select.options[select.selectedIndex];
            var role = select.value;
            var isBarangay = role === 'barangay_admin';
            var note = picker.querySelector('[data-role-note]');
            note.textContent = option && option.value ? option.getAttribute('data-note') : '';

            syncSwitch(picker, role);
            var barangay = picker.querySelector('[data-role-barangay]');
            if (barangay) {
                barangay.hidden = !isBarangay;
                barangay.querySelector('select').required = isBarangay;
            }

            var member = picker.querySelector('[data-role-member]');
            var fullName = picker.querySelector('[data-role-fullname]');
            if (!member) return;
            var memberSelect = member.querySelector('[data-role-member-select]');
            member.hidden = isBarangay;
            memberSelect.required = !isBarangay;
            if (fullName) {
                fullName.hidden = !isBarangay;
                fullName.querySelector('input').required = isBarangay;
            }

            // Show only the members whose position allows the chosen role.
            var visible = 0;
            Array.prototype.forEach.call(memberSelect.options, function (choice) {
                if (!choice.value) return;
                var fits = !role || (choice.getAttribute('data-roles') || '').split(' ').indexOf(role) !== -1;
                choice.hidden = !fits;
                choice.disabled = !fits;
                if (fits) visible++;
            });
            var current = memberSelect.options[memberSelect.selectedIndex];
            if (current && current.value && current.disabled) memberSelect.value = '';

            var memberNote = member.querySelector('[data-role-member-note]');
            var link = memberNote.querySelector('a');
            memberNote.firstChild.textContent = role && !isBarangay && visible === 0
                ? 'No OSCA member without an account can have this role. '
                : NOTE;
            if (link) memberNote.appendChild(link);
        }
        // A Barangay Admin's name is read from the barangay's representative; it can still be typed over.
        function fillRepresentative(picker) {
            var barangaySelect = picker.querySelector('[data-role-barangay] select');
            var fullName = picker.querySelector('[data-role-fullname] input');
            var note = picker.querySelector('[data-role-barangay-note]');
            if (!barangaySelect || !fullName) return;
            var option = barangaySelect.options[barangaySelect.selectedIndex];
            var name = option && option.value ? option.getAttribute('data-representative') || '' : '';
            var current = option && option.value ? option.getAttribute('data-current-admin') || '' : '';
            if (!fullName.value.trim() || fullName.dataset.autoFilled === '1') {
                fullName.value = name;
                fullName.dataset.autoFilled = name ? '1' : '';
            }
            if (note) {
                note.textContent = current
                    ? 'Current Barangay Admin: ' + current + '. Saving makes a new account and archives theirs.'
                    : 'This barangay has no Barangay Admin account yet.';
            }
        }
        function init() {
            document.querySelectorAll('[data-role-picker]').forEach(function (picker) {
                sync(picker);
                var barangaySelect = picker.querySelector('[data-role-barangay] select');
                var fullName = picker.querySelector('[data-role-fullname] input');
                if (barangaySelect) {
                    barangaySelect.addEventListener('change', function () { fillRepresentative(picker); });
                    if (barangaySelect.value) fillRepresentative(picker);
                }
                if (fullName) fullName.addEventListener('input', function () { fullName.dataset.autoFilled = ''; });
                picker.querySelector('[data-role-select]').addEventListener('change', function () { sync(picker); });
                var memberSelect = picker.querySelector('[data-role-member-select]');
                if (memberSelect) memberSelect.addEventListener('change', function () { syncSwitch(picker, picker.querySelector('[data-role-select]').value); });
            });
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    })();
</script>
@endonce
