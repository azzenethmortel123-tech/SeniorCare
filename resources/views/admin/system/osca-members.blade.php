@extends('layouts.system_admin')

@section('title', 'About OSCA Members')
@section('page_title', 'About OSCA Members')
@section('page_subtitle', 'Manage the people displayed on the Senior Portal')

@section('extra_style')
    <style>
        /* Each person is a small card in a grid. */
        .om-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 14px; padding: 16px; }
        .om-tile {
            display: flex; flex-direction: column; align-items: stretch; gap: 8px; text-align: center;
            padding: 14px 12px; border: 1px solid var(--sa-border); border-radius: 12px; background: #fff;
            transition: border-color .15s, box-shadow .15s;
        }
        .om-tile:hover { border-color: #b9cdc8; box-shadow: 0 4px 14px rgba(16, 40, 30, .06); }
        .om-tile-name { font-weight: 700; color: var(--sa-text-dark); font-size: .92rem; line-height: 1.25; }
        .om-tile-sub { font-size: .78rem; color: #56625A; line-height: 1.3; }
        .om-tile-kicker { font-size: .78rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--sa-accent); }
        .om-tile-actions { display: flex; gap: 6px; justify-content: center; margin-top: auto; padding-top: 4px; }
        .om-tile .om-photo-btn { align-self: center; }
        .om-tile .om-account { text-align: center; margin-top: 0; }

        /* Photo picker: click the photo to choose a new one. */
        .om-photo { display: flex; flex-direction: column; align-items: center; gap: 4px; }
        .om-photo-btn {
            position: relative; width: 64px; height: 64px; padding: 0; border: 2px solid var(--sa-border);
            border-radius: 50%; background: #e8f0e9; color: var(--os-forest-2, #1e4d24); cursor: pointer; overflow: visible;
            transition: border-color .15s, box-shadow .15s;
        }
        .om-photo-btn:hover, .om-photo-btn:focus-visible { border-color: var(--sa-accent); box-shadow: 0 0 0 3px rgba(31,111,92,.18); outline: none; }
        .om-photo-btn img, .om-photo-btn .om-photo-empty {
            width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: flex; align-items: center; justify-content: center; font-size: 1.6rem;
        }
        .om-photo-badge {
            position: absolute; right: -4px; bottom: -4px; width: 26px; height: 26px; border-radius: 50%;
            background: var(--sa-accent); color: #fff; border: 2px solid #fff; display: flex; align-items: center; justify-content: center; font-size: .75rem;
        }
        .om-photo-link { border: 0; background: none; padding: 6px 4px; min-height: 30px; font-size: .78rem; font-weight: 600; color: var(--sa-accent); line-height: 1.2; }
        .om-photo-link:hover { text-decoration: underline; }
        .om-photo-link.is-danger { color: var(--os-danger, #b42318); font-weight: 500; }
        .om-photo-status { font-size: .78rem; color: #56625A; min-height: 1em; text-align: center; }
        .om-photo-status.is-error { color: var(--os-danger, #b42318); }
        .om-photo.is-busy .om-photo-btn { opacity: .6; pointer-events: none; }

        /* Add Member photo box */
        .om-add-photo {
            display: flex; align-items: center; gap: 14px; width: 100%; padding: 12px 14px; cursor: pointer;
            border: 2px dashed var(--sa-border); border-radius: 12px; background: #fafcfc; transition: border-color .15s, background .15s;
        }
        .om-add-photo:hover, .om-add-photo:focus-within { border-color: var(--sa-accent); background: #f1f7f5; }
        .om-add-photo .om-photo-btn { width: 56px; height: 56px; flex: 0 0 56px; pointer-events: none; }
        .om-add-photo strong { display: block; color: var(--sa-text-dark); font-size: .92rem; }
        .om-add-photo small { color: #56625A; }
        .om-account { font-size: .76rem; margin-top: 4px; color: #56625A; }
        .om-account .badge { font-weight: 600; }
    </style>
@endsection

@section('topbar_actions')
    <a href="{{ route($showArchived ? 'admin.system.osca_members' : 'admin.system.osca_members.archived') }}" class="btn-sa-outline">
        <i class="bi bi-{{ $showArchived ? 'arrow-left' : 'archive' }} me-1"></i>
        {{ $showArchived ? 'Current Members' : 'View Archive' }}
    </a>
@endsection

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(!$showArchived)
    <div class="sa-intro">
        Only people who can have an account are listed here: the <strong>OSCA Head</strong>, the <strong>Federation President</strong>, and the <strong>Assistant Secretary</strong> and <strong>Job Order</strong> staff (Encoder accounts; the System Admin is chosen from them). Make their accounts in <a href="{{ route('admin.system.accounts') }}">Manage Accounts</a>. Barangay representatives come from the Barangay Admin accounts.
    </div>

    <div class="sa-card mb-4">
        <div class="sa-card-header"><i class="bi bi-person-plus-fill me-1"></i> Add Member</div>
        <div class="p-4">
            <form method="POST" enctype="multipart/form-data" action="{{ route('admin.system.osca_members.store') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-12">
                    <span class="form-label d-block">Photo (optional)</span>
                    <label class="om-add-photo mb-0" for="member-photo" data-photo-picker>
                        <span class="om-photo-btn" aria-hidden="true">
                            <img alt="" hidden data-photo-preview>
                            <span class="om-photo-empty" data-photo-empty><i class="bi bi-person-fill"></i></span>
                            <span class="om-photo-badge"><i class="bi bi-camera-fill"></i></span>
                        </span>
                        <span>
                            <strong data-photo-title>Click to choose a photo</strong>
                            <small data-photo-status>JPG, PNG, or WEBP, up to 4 MB.</small>
                        </span>
                    </label>
                    <input class="visually-hidden" id="member-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-photo-input>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="position_key">Position</label>
                    <select class="form-select" id="position_key" name="position_key" required>
                        <option value="" disabled @selected(!old('position_key'))>-- Choose the position --</option>
                        @foreach(\App\Services\OscaPositions::POSITIONS as $key => [$label, , $roles])
                            <option value="{{ $key }}" @selected(old('position_key') === $key)>{{ $label }} ({{ implode(' or ', array_map([\App\Services\AdminRoles::class, 'label'], $roles)) }} account)</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="member_name">Name</label>
                    <input class="form-control" id="member_name" name="member_name" maxlength="150" value="{{ old('member_name') }}" required>
                </div>
                <div class="col-md-2 d-grid">
                    <button class="btn-sa-primary" type="submit"><i class="bi bi-plus-lg me-1"></i> Add Member</button>
                </div>
            </form>
            <small class="text-muted d-block mt-2">The OSCA Head and the Federation President are one person each. You can add several Assistant Secretary and Job Order staff.</small>
        </div>
    </div>
    @else
        <div class="alert alert-secondary">Archived members are hidden from the Senior Portal. You can restore a member at any time.</div>
    @endif

    <div class="row g-3 mb-3">
    @foreach($memberGroups as $groupKey => $groupLabel)
        @continue($groupKey === 'other' && $officeMembers->get('other', collect())->isEmpty())
        {{-- The OSCA Head and the Federation President are one person each: their sections sit side by side. --}}
        <div class="{{ in_array($groupKey, ['osca_head', 'federation_president'], true) ? 'col-lg-6' : 'col-12' }}">
        <div class="sa-card osca-member-card h-100">
            <div class="sa-card-header">{{ $groupLabel }}</div>
            @if($groupKey === 'other' && !$showArchived)
                <div class="alert alert-warning rounded-0 mb-0 small">
                    These were added before and cannot have an account. Choose one of the positions and click Save, or archive them.
                </div>
            @endif
            @php $sectionMembers = $officeMembers->get($groupKey, collect()); @endphp
            @if($sectionMembers->isEmpty())
                <p class="text-muted small text-center py-3 mb-0">{{ $showArchived ? 'No archived members.' : 'No member yet. Add one above.' }}</p>
            @else
            <div class="om-grid">
                @foreach($sectionMembers as $member)
                    @if($showArchived)
                        <div class="om-tile">
                            <span class="om-photo-btn" style="cursor:default">
                                @if($member->photo_path)
                                    <img src="{{ asset('storage/' . $member->photo_path) }}" alt="">
                                @else
                                    <span class="om-photo-empty"><i class="bi bi-person-fill"></i></span>
                                @endif
                            </span>
                            <div class="om-tile-name">{{ $member->member_name }}</div>
                            <div class="om-tile-sub">{{ $member->position }}</div>
                            <div class="om-tile-sub">Archived {{ \Carbon\Carbon::parse($member->archived_at)->format('M d, Y') }}</div>
                            <form method="POST" action="{{ route('admin.system.osca_members.restore', $member->id) }}" class="om-tile-actions">
                                @csrf
                                <button class="btn-sa-success btn-sm" type="submit"><i class="bi bi-arrow-counterclockwise me-1"></i> Restore</button>
                            </form>
                        </div>
                    @else
                        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.system.osca_members.update', $member->id) }}" class="om-tile">
                            @csrf
                            <div class="om-photo" data-photo-picker data-photo-autosubmit>
                                <button type="button" class="om-photo-btn" data-photo-open aria-label="Change photo of {{ $member->member_name }}" title="Click to change photo">
                                    <img src="{{ $member->photo_path ? asset('storage/' . $member->photo_path) : '' }}" alt="" @if(!$member->photo_path) hidden @endif data-photo-preview>
                                    <span class="om-photo-empty" @if($member->photo_path) hidden @endif data-photo-empty><i class="bi bi-person-fill"></i></span>
                                    <span class="om-photo-badge"><i class="bi bi-camera-fill"></i></span>
                                </button>
                                <div class="d-flex gap-2 justify-content-center">
                                    <button type="button" class="om-photo-link" data-photo-open>{{ $member->photo_path ? 'Change photo' : 'Add photo' }}</button>
                                    @if($member->photo_path)
                                        <button type="submit" class="om-photo-link is-danger" name="remove_photo" value="1" data-confirm="Remove the photo of {{ $member->member_name }}?">Remove</button>
                                    @endif
                                </div>
                                <span class="om-photo-status" data-photo-status></span>
                                <input class="visually-hidden" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-photo-input tabindex="-1" aria-hidden="true">
                            </div>

                            <label class="visually-hidden" for="member-name-{{ $member->id }}">Name</label>
                            <input class="form-control form-control-sm text-center fw-semibold" id="member-name-{{ $member->id }}" name="member_name" maxlength="150" value="{{ $member->member_name }}" required>

                            <label class="visually-hidden" for="member-position-{{ $member->id }}">Position</label>
                            <select class="form-select form-select-sm" id="member-position-{{ $member->id }}" name="position_key" @if($member->position_key) required @endif>
                                @unless($member->position_key)
                                    <option value="" selected>Choose a position</option>
                                @endunless
                                @foreach(\App\Services\OscaPositions::POSITIONS as $key => [$label])
                                    <option value="{{ $key }}" @selected($member->position_key === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @unless($member->position_key)
                                <div class="om-tile-sub">Was: {{ $member->position }}</div>
                            @endunless

                            <div class="om-account">
                                @if($member->account)
                                    <span class="badge {{ (int) $member->account->active === 1 ? 'text-bg-success' : 'text-bg-secondary' }}">{{ \App\Services\AdminRoles::label($member->account->role) }}{{ (int) $member->account->active === 1 ? '' : ' · inactive' }}</span>
                                    <span class="d-block">{{ $member->account->username }}</span>
                                @elseif($member->position_key)
                                    No account yet<br><a href="{{ route('admin.system.accounts.create', ['member' => $member->id]) }}">Create account</a>
                                @else
                                    Cannot have an account
                                @endif
                            </div>

                            <div class="om-tile-actions">
                                <button class="btn-sa-outline btn-sm" type="submit"><i class="bi bi-save me-1"></i> Save</button>
                                <button class="btn-sa-danger btn-sm" type="submit" formaction="{{ route('admin.system.osca_members.archive', $member->id) }}" formnovalidate data-confirm="Archive this OSCA member?" aria-label="Archive {{ $member->member_name }}" title="Archive"><i class="bi bi-archive"></i></button>
                            </div>
                        </form>
                    @endif
                @endforeach
            </div>
            @endif
        </div>
        </div>
    @endforeach
    </div>

    @if(!$showArchived)
    <div class="sa-card">
        <div class="sa-card-header"><i class="bi bi-geo-alt-fill me-1"></i> Barangay Representatives</div>
        @if($barangays->isEmpty())
            <p class="text-muted small text-center py-3 mb-0">No barangays found.</p>
        @else
        <div class="om-grid">
            @foreach($barangays as $barangay)
                <form method="POST" enctype="multipart/form-data" action="{{ route('admin.system.osca_members.barangay.photo', $barangay->id) }}" class="om-tile">
                    @csrf
                    <div class="om-tile-kicker">{{ $barangay->name }}</div>
                    <div class="om-photo" data-photo-picker data-photo-autosubmit>
                        <button type="button" class="om-photo-btn" data-photo-open aria-label="Change photo of the {{ $barangay->name }} representative" title="Click to change photo">
                            <img src="{{ $barangay->photo_path ? asset('storage/' . $barangay->photo_path) : '' }}" alt="" @if(!$barangay->photo_path) hidden @endif data-photo-preview>
                            <span class="om-photo-empty" @if($barangay->photo_path) hidden @endif data-photo-empty><i class="bi bi-person-fill"></i></span>
                            <span class="om-photo-badge"><i class="bi bi-camera-fill"></i></span>
                        </button>
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="button" class="om-photo-link" data-photo-open>{{ $barangay->photo_path ? 'Change photo' : 'Add photo' }}</button>
                            @if($barangay->photo_path)
                                <button type="submit" class="om-photo-link is-danger" name="remove_photo" value="1" data-confirm="Remove the photo of the {{ $barangay->name }} representative?">Remove</button>
                            @endif
                        </div>
                        <span class="om-photo-status" data-photo-status></span>
                        <input class="visually-hidden" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-photo-input tabindex="-1" aria-hidden="true">
                    </div>
                    <div class="om-tile-name">{{ $barangay->member_name ?: 'Not appointed' }}</div>
                    <div class="om-tile-sub">Barangay Admin</div>
                    <div class="om-tile-actions">
                        @if($barangay->account_id)
                            <a class="btn-sa-outline btn-sm" href="{{ route('admin.system.accounts.barangay_admin.edit', $barangay->account_id) }}" data-edit-popup><i class="bi bi-pencil me-1"></i> Edit account</a>
                        @else
                            <span class="text-muted small">No account yet</span>
                        @endif
                    </div>
                </form>
            @endforeach
        </div>
        @endif
    </div>
    @endif

    <script src="{{ asset('assets/js/osca-edit-popup.js') }}?v=1" defer></script>
    <script>
    (() => {
        const MAX_BYTES = 4 * 1024 * 1024;
        const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

        document.querySelectorAll('[data-photo-picker]').forEach((picker) => {
            const scope = picker.closest('form') || picker;
            const input = picker.matches('label') ? document.getElementById(picker.htmlFor) : picker.querySelector('[data-photo-input]');
            const preview = picker.querySelector('[data-photo-preview]');
            const empty = picker.querySelector('[data-photo-empty]');
            const status = picker.querySelector('[data-photo-status]');
            const title = picker.querySelector('[data-photo-title]');
            const hint = status ? status.textContent : '';
            if (!input) return;

            scope.querySelectorAll('[data-photo-open], [data-photo-open-for]').forEach((button) => {
                button.addEventListener('click', () => input.click());
            });

            const say = (text, isError) => {
                if (!status) return;
                status.textContent = text;
                status.classList.toggle('is-error', Boolean(isError));
            };

            input.addEventListener('change', () => {
                const file = input.files && input.files[0];
                if (!file) return;
                if (!TYPES.includes(file.type)) {
                    input.value = '';
                    say('Please choose a JPG, PNG, or WEBP image.', true);
                    return;
                }
                if (file.size > MAX_BYTES) {
                    input.value = '';
                    say('This photo is larger than 4 MB. Please choose a smaller one.', true);
                    return;
                }
                if (preview) {
                    preview.src = URL.createObjectURL(file);
                    preview.hidden = false;
                    if (empty) empty.hidden = true;
                }
                if (picker.hasAttribute('data-photo-autosubmit')) {
                    picker.classList.add('is-busy');
                    say('Uploading...');
                    scope.requestSubmit();
                } else {
                    if (title) title.textContent = 'Photo selected';
                    say(file.name + ' · click to choose another');
                }
            });

            // Images that fail to load (missing file) fall back to the person icon.
            if (preview) {
                preview.addEventListener('error', () => {
                    if (!preview.getAttribute('src')) return;
                    preview.hidden = true;
                    if (empty) empty.hidden = false;
                });
            }
            if (!picker.hasAttribute('data-photo-autosubmit') && status) {
                scope.addEventListener('reset', () => say(hint));
            }
        });
    })();
    </script>
@endsection
