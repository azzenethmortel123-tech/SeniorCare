{{--
    OSCA Head: service setup, all in pop-ups.
    Classification (card) > sub-class (Manage) > service entries. Needs $setup from ServiceSetupView::build().
--}}
@php
    $classes = $setup['classes'];
    $bySub = $setup['services_by_subclass'];
    $countIn = fn ($class) => collect($class['subclasses'])->sum(fn ($sub) => count($bySub[$sub['id']] ?? []));
    $reopen = session('reopen_modal') ?: old('_modal');
    $formErrors = fn ($modal) => $errors->any() && old('_modal') === $modal;
@endphp
@if(($part ?? 'card') === 'card')
<style>
    .svc-modal .modal-body { padding: 16px 20px !important; }
    .svc-modal .modal-header { padding: 14px 20px; }
    #serviceForm .btn-check:checked + .btn { background: var(--os-forest-2, #225026) !important; border-color: var(--os-forest-2, #225026) !important; color: #fff !important; }
    #serviceForm .btn-check + .btn { background: #fff; color: var(--os-forest-2, #225026); border-color: #9fc2a4; }
    .svc-class-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px; }
    .svc-class-card { display: flex; gap: 12px; align-items: center; width: 100%; padding: 14px; border: 1px solid #dfe8e1; border-radius: 12px; background: #fff; text-align: left; transition: border-color .15s, box-shadow .15s; }
    .svc-class-card:hover { border-color: var(--os-forest-2, #2d6a33); box-shadow: 0 4px 14px rgba(34, 80, 38, .1); }
    .svc-class-card.is-hidden { opacity: .6; }
    .svc-class-icon { display: grid; flex: 0 0 44px; width: 44px; height: 44px; place-items: center; border-radius: 10px; background: var(--os-forest-soft, #e8f3ea); color: var(--os-forest-2, #225026); font-size: 1.3rem; }
    .svc-class-card strong { display: block; color: var(--os-forest, #17381a); }
    .svc-class-card small { color: var(--os-text-2, #6b7a6e); }
    .svc-class-add { justify-content: center; border-style: dashed; color: var(--os-forest-2, #225026); font-weight: 700; }
    .svc-sub-row, .svc-item { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 10px 12px; border: 1px solid #e3ebe5; border-radius: 10px; background: #fff; }
    .svc-sub-row + .svc-sub-row, .svc-item + .svc-item { margin-top: 8px; }
    .svc-sub-row > div, .svc-item > div:first-child { flex: 1 1 220px; min-width: 0; }
    .svc-sub-row strong, .svc-item strong { color: var(--os-forest, #17381a); }
    .svc-muted { color: var(--os-text-2, #6b7a6e); font-size: .85rem; }
    .svc-chip { display: inline-block; padding: 1px 8px; border-radius: 999px; background: var(--os-forest-soft, #eef5ef); color: var(--os-forest-2, #225026); font-size: .75rem; font-weight: 700; }
    .svc-chip.gold { background: #fdf3d3; color: #7a5a00; }
    .svc-chip.grey { background: #eef0f1; color: #5c6670; }
    .svc-icon-pick { display: flex; flex-wrap: wrap; gap: 6px; }
    .svc-icon-pick label { display: grid; width: 40px; height: 40px; place-items: center; border: 1px solid #d5e0d7; border-radius: 8px; cursor: pointer; font-size: 1.15rem; color: var(--os-forest-2, #225026); }
    .svc-icon-pick input { position: absolute; opacity: 0; pointer-events: none; }
    .svc-icon-pick input:checked + label { border-color: var(--os-forest-2, #225026); background: var(--os-forest-soft, #e8f3ea); box-shadow: 0 0 0 2px rgba(34, 80, 38, .2); }
    .svc-section-title { margin: 14px 0 8px; color: var(--os-forest-2, #225026); font-size: .8rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
    .svc-req-row2 { display: grid; grid-template-columns: minmax(180px, 2fr) minmax(100px, 1fr) minmax(110px, 1fr) 76px auto; gap: 6px; align-items: start; padding: 8px; border: 1px solid #e3ebe5; border-radius: 8px; }
    .svc-req-row2 + .svc-req-row2 { margin-top: 6px; }
    .svc-req-row2 [data-req-other] { grid-column: 1 / -1; }
    .svc-ids { grid-column: 1 / -1; padding: 8px 10px; border: 1px dashed #c9d8cc; border-radius: 8px; background: #f8fbf8; }
    .svc-ids[hidden] { display: none; }
    .svc-ids-head { display: flex; flex-wrap: wrap; gap: 4px 10px; justify-content: space-between; align-items: center; font-size: .85rem; color: var(--os-forest-2, #225026); }
    .svc-ids-quick { color: var(--os-text-3, #94a3b8); font-size: .8rem; }
    .svc-ids-quick .btn-link { font-size: .8rem; color: var(--os-forest-2, #225026); text-decoration: none; }
    .svc-ids-rule { margin: 2px 0 6px; color: var(--os-text-2, #6b7a6e); font-size: .78rem; }
    .svc-ids-group { margin: 0 0 6px; padding: 0; border: 0; }
    .svc-ids-group legend { float: none; width: auto; margin: 0 0 2px; color: #4f5f52; font-size: .78rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; }
    .svc-ids-group { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 2px 12px; }
    .svc-ids-group legend { grid-column: 1 / -1; }
    .svc-ids-item { display: flex; gap: 6px; align-items: flex-start; font-size: .82rem; line-height: 1.3; cursor: pointer; }
    .svc-ids-item input { margin-top: 2px; }
    .svc-tier-row, .svc-tier-head { display: grid; grid-template-columns: var(--tier-cols, 1fr 1.3fr 40px); gap: 6px; align-items: center; }
    .svc-tier-head { margin-bottom: 4px; color: #4f5f52; font-size: .78rem; font-weight: 700; }
    [data-tier-rows] { --tier-cols: inherit; }
    .svc-tier-row + .svc-tier-row { margin-top: 6px; }
    .svc-box { padding: 12px; border: 1px solid #e3ebe5; border-radius: 10px; background: #f8fbf8; }
    @media (max-width: 575px) { .svc-req-row2 { grid-template-columns: 1fr 1fr; } .svc-req-row2 > :first-child { grid-column: 1 / -1; } }
</style>

<div class="content-card" id="serviceSetup">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div>
            <div class="card-title mb-0"><i class="bi bi-diagram-3-fill text-success"></i> Services Offered by OSCA</div>
            <small class="text-muted">Classification → sub-class → services. Tap a classification to manage it.</small>
        </div>
    </div>
    @unless($setup['ready'])
        <div class="alert alert-warning small mb-0">Run <strong>php artisan migrate --force</strong> on the server first to set up classifications.</div>
    @else
        <div class="svc-class-grid">
            @foreach($classes as $class)
                <button type="button" class="svc-class-card {{ $class['active'] ? '' : 'is-hidden' }}" data-bs-toggle="modal" data-bs-target="#classModal-{{ $class['id'] }}">
                    <span class="svc-class-icon"><i class="bi {{ $class['icon'] }}"></i></span>
                    <span class="flex-grow-1 min-w-0">
                        <strong>{{ $class['name'] }}</strong>
                        <small>{{ count($class['subclasses']) }} sub-class{{ count($class['subclasses']) === 1 ? '' : 'es' }} · {{ $countIn($class) }} service{{ $countIn($class) === 1 ? '' : 's' }}@unless($class['active']) · Hidden @endunless</small>
                    </span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </button>
            @endforeach
            <button type="button" class="svc-class-card svc-class-add" data-bs-toggle="modal" data-bs-target="#addClassModal"><i class="bi bi-plus-lg"></i> Classification</button>
        </div>
        @if($setup['unsorted']->isNotEmpty())
            <div class="alert alert-warning small mt-3 mb-0">
                {{ $setup['unsorted']->count() }} service(s) have no sub-class: {{ $setup['unsorted']->pluck('title')->implode(', ') }}. Open one to put it in a sub-class.
                @foreach($setup['unsorted'] as $service)
                    <button type="button" class="btn btn-link btn-sm p-0 ms-1" data-service-edit='@json($service->edit)'>Edit {{ $service->title }}</button>
                @endforeach
            </div>
        @endif
    @endunless
</div>

@endif

@if(($part ?? 'card') === 'modals' && $setup['ready'])
{{-- Add classification --}}
<div class="modal fade application-modal svc-modal" id="addClassModal" tabindex="-1" aria-labelledby="addClassTitle">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.services.classes.store') }}" class="modal-content border-0 shadow">
            @csrf
            <input type="hidden" name="_modal" value="addClassModal">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="addClassTitle"><i class="bi bi-plus-square me-2"></i>Add classification</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if($formErrors('addClassModal'))<div class="alert alert-danger small py-2">{{ $errors->first() }}</div>@endif
                <label class="form-label fw-semibold small" for="classChoice">Classification</label>
                <select id="classChoice" name="name_choice" class="form-select" data-other-toggle="#classOther" required>
                    <option value="">-- Select --</option>
                    @foreach($setup['suggested'] as $name => $icon)
                        <option value="{{ $name }}" data-icon="{{ $icon }}" @selected(old('name_choice') === $name)>{{ $name }}</option>
                    @endforeach
                    <option value="__other" @selected(old('name_choice') === '__other')>Others (type it)</option>
                </select>
                <div id="classOther" class="mt-2" hidden>
                    <input type="text" name="name_other" class="form-control" maxlength="120" placeholder="Name of the classification" value="{{ old('name_other') }}">
                </div>
                <div class="form-text">If the name already exists, it is not added again.</div>
                <label class="form-label fw-semibold small mt-3">Icon</label>
                <div class="svc-icon-pick">
                    @foreach($setup['icons'] as $icon)
                        <input type="radio" name="icon" id="addIcon-{{ $icon }}" value="{{ $icon }}" @checked(old('icon', 'bi-grid') === $icon)><label for="addIcon-{{ $icon }}" title="{{ $icon }}"><i class="bi {{ $icon }}"></i></label>
                    @endforeach
                </div>
                <label class="form-label fw-semibold small mt-3" for="addClassDesc">Description <span class="text-muted fw-normal">(optional)</span></label>
                <textarea id="addClassDesc" name="description" class="form-control" rows="2" maxlength="500">{{ old('description') }}</textarea>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check2 me-1"></i>Add</button>
            </div>
        </form>
    </div>
</div>

{{-- Each classification: its sub-classes --}}
@foreach($classes as $class)
    @php $modal = 'classModal-' . $class['id']; @endphp
    <div class="modal fade application-modal svc-modal" id="{{ $modal }}" tabindex="-1" aria-labelledby="{{ $modal }}Title">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="{{ $modal }}Title"><i class="bi {{ $class['icon'] }} me-2 text-success"></i>{{ $class['name'] }} @unless($class['active'])<span class="svc-chip grey ms-1">Hidden</span>@endunless</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @if($formErrors($modal))<div class="alert alert-danger small py-2">{{ $errors->first() }}</div>@endif
                    @if($class['description'])<p class="svc-muted">{{ $class['description'] }}</p>@endif
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="svc-section-title mt-0">Sub-classes</div>
                        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="collapse" data-bs-target="#{{ $modal }}-addSub"><i class="bi bi-plus-lg"></i> Sub-class</button>
                    </div>
                    <div class="collapse {{ $formErrors($modal) && old('_form') === 'sub' ? 'show' : '' }}" id="{{ $modal }}-addSub">
                        <form method="POST" action="{{ route('admin.services.subclasses.store', $class['id']) }}" class="svc-box mb-2">
                            @csrf
                            <input type="hidden" name="_modal" value="{{ $modal }}"><input type="hidden" name="_form" value="sub">
                            <div class="row g-2">
                                <div class="col-md-6"><label class="form-label small fw-semibold">Name</label><input type="text" name="name" class="form-control form-control-sm" maxlength="120" placeholder="e.g. Provincial" required></div>
                                <div class="col-md-6"><label class="form-label small fw-semibold">Agency / office <span class="text-muted fw-normal">(optional)</span></label><input type="text" name="agency" class="form-control form-control-sm" maxlength="120" placeholder="e.g. PSWDO"></div>
                                <div class="col-12"><label class="form-label small fw-semibold">Description <span class="text-muted fw-normal">(where it comes from, who it is for)</span></label><textarea name="description" class="form-control form-control-sm" rows="2" maxlength="500"></textarea></div>
                            </div>
                            <div class="text-end mt-2"><button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Add sub-class</button></div>
                        </form>
                    </div>
                    @forelse($class['subclasses'] as $sub)
                        <div class="svc-sub-row">
                            <div>
                                <strong>{{ $sub['name'] }}</strong> @if($sub['agency'])<span class="svc-muted">· {{ $sub['agency'] }}</span>@endif
                                @unless($sub['active'])<span class="svc-chip grey ms-1">Hidden</span>@endunless
                                <div class="svc-muted">{{ count($bySub[$sub['id']] ?? []) }} service(s){{ $sub['description'] ? ' · ' . \Illuminate\Support\Str::limit($sub['description'], 80) : '' }}</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#subclassModal-{{ $sub['id'] }}">Manage <i class="bi bi-chevron-right"></i></button>
                        </div>
                    @empty
                        <p class="svc-muted mb-0">No sub-classes yet. Add one, e.g. Provincial, Municipal, ECAP.</p>
                    @endforelse

                    <div class="svc-section-title">Classification settings</div>
                    <form method="POST" action="{{ route('admin.services.classes.update', $class['id']) }}" class="svc-box">
                        @csrf
                        <input type="hidden" name="_modal" value="{{ $modal }}">
                        <div class="row g-2">
                            <div class="col-md-7"><label class="form-label small fw-semibold">Name</label><input type="text" name="name" class="form-control form-control-sm" maxlength="120" value="{{ $class['name'] }}" required></div>
                            <div class="col-md-5 d-flex align-items-end"><label class="form-check mb-1"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked($class['active'])> <span class="form-check-label small">Shown to seniors</span></label></div>
                            <div class="col-12"><div class="svc-icon-pick">
                                @foreach($setup['icons'] as $icon)
                                    <input type="radio" name="icon" id="{{ $modal }}-icon-{{ $icon }}" value="{{ $icon }}" @checked($class['icon'] === $icon)><label for="{{ $modal }}-icon-{{ $icon }}"><i class="bi {{ $icon }}"></i></label>
                                @endforeach
                            </div></div>
                            <div class="col-12"><textarea name="description" class="form-control form-control-sm" rows="2" maxlength="500" placeholder="Description (optional)">{{ $class['description'] }}</textarea></div>
                        </div>
                        <div class="d-flex justify-content-between mt-2">
                            @if(!$class['subclasses'])
                                <button type="submit" form="{{ $modal }}-delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Remove</button>
                            @else<span></span>@endif
                            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Save</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('admin.services.classes.destroy', $class['id']) }}" id="{{ $modal }}-delete" data-confirm="Remove the classification &quot;{{ $class['name'] }}&quot;?" data-confirm-ok="Remove" data-confirm-tone="danger">@csrf</form>
                </div>
            </div>
        </div>
    </div>

    {{-- Each sub-class: its services --}}
    @foreach($class['subclasses'] as $sub)
        @php $subModal = 'subclassModal-' . $sub['id']; @endphp
        <div class="modal fade application-modal svc-modal" id="{{ $subModal }}" tabindex="-1" aria-labelledby="{{ $subModal }}Title">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="{{ $subModal }}Title">
                            <button type="button" class="btn btn-sm btn-light me-1" data-bs-toggle="modal" data-bs-target="#{{ $modal }}" aria-label="Back to {{ $class['name'] }}"><i class="bi bi-arrow-left"></i></button>
                            <span class="svc-muted fw-normal">{{ $class['name'] }} ›</span> {{ $sub['name'] }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if($formErrors($subModal))<div class="alert alert-danger small py-2">{{ $errors->first() }}</div>@endif
                        @if($sub['description'])<p class="svc-muted">{{ $sub['description'] }}</p>@endif
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="svc-section-title mt-0">Services</div>
                            <button type="button" class="btn btn-sm btn-success" data-service-new="{{ $sub['id'] }}" data-service-back="#{{ $subModal }}"><i class="bi bi-plus-lg"></i> Service</button>
                        </div>
                        @forelse($bySub[$sub['id']] ?? [] as $service)
                            @php $open = $service->status === 'Active'; @endphp
                            <div class="svc-item">
                                <div>
                                    <strong>{{ $service->title }}</strong>
                                    <span class="svc-chip {{ $service->service_type === 'age_incentive' ? 'gold' : '' }} ms-1">{{ $service->service_type === 'age_incentive' ? 'Cash incentive' : 'Service' }}</span>
                                    <span class="svc-chip grey">{{ $service->age_label }}</span>
                                    <span class="svc-chip grey"><i class="bi bi-arrow-repeat"></i> {{ $service->frequency_label }}</span>
                                    @unless($open)<span class="svc-chip grey">Closed</span>@endunless
                                    <div class="svc-muted">
                                        @if($service->tiers)
                                            {{ collect($service->tiers)->map(fn ($tier) => $tier['age_from'] . ': ₱' . number_format($tier['amount']))->implode(' · ') }} ·
                                        @endif
                                        {{ count($service->requirements) }} requirement(s)
                                        @if($service->form_name) · <i class="bi bi-file-earmark-arrow-down"></i> form @endif
                                    </div>
                                </div>
                                <div class="d-flex gap-1 flex-wrap">
                                    <button type="button" class="btn btn-sm btn-outline-success" data-service-edit='@json($service->edit)' data-service-back="#{{ $subModal }}"><i class="bi bi-pencil"></i> Edit</button>
                                    <form method="POST" action="{{ route('admin.services.updateStatus', $service->id) }}" data-confirm="{{ $open ? 'Close this service? Seniors can no longer apply; existing applications continue.' : 'Open this service again?' }}" data-confirm-ok="{{ $open ? 'Close' : 'Open' }}" data-confirm-tone="{{ $open ? 'danger' : 'success' }}">
                                        @csrf<input type="hidden" name="status" value="{{ $open ? 'Inactive' : 'Active' }}">
                                        <button type="submit" class="btn btn-sm {{ $open ? 'btn-outline-secondary' : 'btn-outline-success' }}">{{ $open ? 'Close' : 'Open' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.services.destroy', $service->id) }}" data-confirm="Remove &quot;{{ $service->title }}&quot;? This cannot be undone." data-confirm-ok="Remove" data-confirm-tone="danger">
                                        @csrf<button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Remove {{ $service->title }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="svc-muted mb-0">No services yet. Tap <strong>+ Service</strong> to add one.</p>
                        @endforelse

                        <div class="svc-section-title">Sub-class settings</div>
                        <form method="POST" action="{{ route('admin.services.subclasses.update', $sub['id']) }}" class="svc-box">
                            @csrf
                            <input type="hidden" name="_modal" value="{{ $subModal }}">
                            <div class="row g-2">
                                <div class="col-md-6"><label class="form-label small fw-semibold">Name</label><input type="text" name="name" class="form-control form-control-sm" maxlength="120" value="{{ $sub['name'] }}" required></div>
                                <div class="col-md-6"><label class="form-label small fw-semibold">Agency / office</label><input type="text" name="agency" class="form-control form-control-sm" maxlength="120" value="{{ $sub['agency'] }}"></div>
                                <div class="col-12"><textarea name="description" class="form-control form-control-sm" rows="2" maxlength="500" placeholder="Where it comes from, who it is for">{{ $sub['description'] }}</textarea></div>
                                <div class="col-12"><label class="form-check"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked($sub['active'])> <span class="form-check-label small">Shown to seniors</span></label></div>
                            </div>
                            <div class="d-flex justify-content-between mt-2">
                                @if(empty($bySub[$sub['id']]))
                                    <button type="submit" form="{{ $subModal }}-delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Remove</button>
                                @else<span></span>@endif
                                <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Save</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.services.subclasses.destroy', $sub['id']) }}" id="{{ $subModal }}-delete" data-confirm="Remove the sub-class &quot;{{ $sub['name'] }}&quot;?" data-confirm-ok="Remove" data-confirm-tone="danger">@csrf</form>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endforeach

{{-- Add / edit a service (filled in by the script) --}}
<div class="modal fade application-modal svc-modal" id="serviceModal" tabindex="-1" aria-labelledby="serviceModalTitle">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <form method="POST" action="{{ route('admin.services.store') }}" class="modal-content border-0 shadow" id="serviceForm" enctype="multipart/form-data"
              data-store="{{ route('admin.services.store') }}" data-update="{{ url('/admin/services/__ID__/update') }}">
            @csrf
            <input type="hidden" name="_modal" value="serviceModal">
            <input type="hidden" name="_edit_id" value="">
            <input type="hidden" name="_back" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="serviceModalTitle"><i class="bi bi-plus-square me-2"></i><span data-svc-heading>Add service</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if($formErrors('serviceModal'))<div class="alert alert-danger small py-2"><ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                <div class="row g-2">
                    <div class="col-12">
                        <label class="form-label fw-semibold small" for="svcSubclass">Sub-class</label>
                        <select id="svcSubclass" name="subclass_id" class="form-select" required>
                            @foreach($classes as $class)
                                <optgroup label="{{ $class['name'] }}">
                                    @foreach($class['subclasses'] as $sub)<option value="{{ $sub['id'] }}">{{ $sub['name'] }}</option>@endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold small" for="svcTitle">Service name</label>
                        <input type="text" id="svcTitle" name="title" class="form-control" maxlength="150" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small" for="svcOffice">Office</label>
                        <input type="text" id="svcOffice" name="office" class="form-control" maxlength="100" value="OSCA Office">
                    </div>
                    <div class="col-12">
                        <span class="form-label fw-semibold small d-block">Type</span>
                        <div class="btn-group" role="group" aria-label="Type of service">
                            <input type="radio" class="btn-check" name="service_type" id="svcTypeStandard" value="standard" checked>
                            <label class="btn btn-outline-success btn-sm" for="svcTypeStandard"><i class="bi bi-file-earmark-text me-1"></i>Regular service</label>
                            <input type="radio" class="btn-check" name="service_type" id="svcTypeCash" value="age_incentive">
                            <label class="btn btn-outline-success btn-sm" for="svcTypeCash"><i class="bi bi-cash-coin me-1"></i>Cash incentive (amount)</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small" for="svcDescription">Description</label>
                        <textarea id="svcDescription" name="description" class="form-control" rows="2" maxlength="2000" placeholder="What it is, where it comes from, and who can apply"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small" for="svcProcessing">Processing time <span class="text-muted fw-normal">(optional)</span></label>
                        <div class="input-group">
                            <input type="number" id="svcProcessing" name="processing_amount" class="form-control" min="1" max="999" placeholder="e.g. 3">
                            <select name="processing_unit" class="form-select" style="max-width: 120px;" aria-label="Unit">
                                <option value="days">day(s)</option>
                                <option value="hours">hour(s)</option>
                            </select>
                        </div>
                        <div class="form-text">Counted from the day the senior applies until it is ready for pickup. Late ones are flagged and listed first.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small" for="svcLocation">Where to apply / claim <span class="text-muted fw-normal">(optional, e.g. OSCA Office, Municipal Hall)</span></label>
                        <input type="text" id="svcLocation" name="location" class="form-control" maxlength="255">
                    </div>
                    <div class="col-12" data-cash-only hidden>
                        <label class="form-label fw-semibold small" for="svcSource">Comes from <span class="text-muted fw-normal">(e.g. Provincial Government of Oriental Mindoro)</span></label>
                        <input type="text" id="svcSource" name="source" class="form-control" maxlength="255">
                    </div>
                </div>

                <div class="svc-section-title">Age</div>
                <div class="svc-box">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="svcAgeRule">Who can apply</label>
                            <select id="svcAgeRule" name="age_rule" class="form-select form-select-sm">
                                <option value="all">For all ages (60 and up)</option>
                                <option value="specific">Specific age(s)</option>
                                <option value="range">Age group (from – to)</option>
                                <option value="brackets" data-cash-only>Age brackets (amount per bracket)</option>
                            </select>
                        </div>
                        <div class="col-md-6" data-age="flat"><label class="form-label small fw-semibold">Amount (₱)</label><input type="number" name="flat_amount" class="form-control form-control-sm" min="0" step="0.01"></div>
                    </div>
                    {{-- Specific ages, age groups or brackets: all in one list, one row each. --}}
                    <div data-age="tiers" class="mt-2">
                        <div class="svc-tier-head" data-tier-head>
                            <span data-col="from">Age</span><span data-col="to">To age</span><span data-col="amount">Amount (₱)</span><span></span>
                        </div>
                        <div data-tier-rows></div>
                        <button type="button" class="btn btn-sm btn-outline-success mt-2" data-tier-add><i class="bi bi-plus-lg"></i> <span data-tier-add-label>Age group</span></button>
                        <div class="form-text" data-tier-note></div>
                    </div>
                    <div class="row g-2 mt-1" data-age="brackets">
                        <div class="col-md-4"><label class="form-label small fw-semibold">Last bracket ends at age <span class="text-muted fw-normal">(blank = no end)</span></label><input type="number" name="until_age" class="form-control form-control-sm" min="50" max="130"></div>
                        <div class="col-md-4"><label class="form-label small fw-semibold">Every year from age <span class="text-muted fw-normal">(optional)</span></label><input type="number" name="yearly_from" class="form-control form-control-sm" min="50" max="130"></div>
                        <div class="col-md-4"><label class="form-label small fw-semibold">Yearly amount (₱)</label><input type="number" name="yearly_amount" class="form-control form-control-sm" min="0" step="0.01"></div>
                    </div>
                    <div class="row g-2 mt-1" data-standard-only>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="svcFrequency">How often can a senior avail it</label>
                            <select id="svcFrequency" name="claim_frequency" class="form-select form-select-sm">
                                @foreach(\App\Services\ServiceCatalog::FREQUENCIES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6 small text-muted d-flex align-items-end">Each senior's record shows how many times they availed it.</div>
                    </div>
                    <div class="row g-2 mt-1" data-cash-only hidden>
                        <div class="col-12 small text-muted">A cash incentive is given once per age, age group or bracket.</div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Can apply this many months before the birthday</label><input type="number" name="apply_months_before" class="form-control form-control-sm" min="0" max="12" value="0"></div>
                        <div class="col-md-6 small text-muted d-flex align-items-end">Seniors get a notice when they reach an age they can apply for.</div>
                    </div>
                </div>

                <div class="svc-section-title">Requirements</div>
                <p class="small text-muted mb-2">Pick the ID or document. <strong>Photocopy</strong>: the senior takes a picture when applying, and you can print it from their documents. <strong>Original</strong>: the senior is told to bring the original to the office.</p>
                <div data-req-rows></div>
                <button type="button" class="btn btn-sm btn-outline-success mt-2" data-req-add><i class="bi bi-plus-lg"></i> Requirement</button>

                <div class="mt-3">
                    <label class="form-label fw-semibold small" for="svcForm">Downloadable form <span class="text-muted fw-normal">(optional)</span></label>
                    <input type="file" id="svcForm" name="form" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                    <div class="form-text">PDF, Word or picture, up to 10 MB. Seniors can download it, fill it out and upload it when they apply.</div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-svc-cancel>Cancel</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check2 me-1"></i>Save service</button>
            </div>
        </form>
    </div>
</div>

<template id="reqRowTemplate">
    <div class="svc-req-row2" data-req-row>
        <select class="form-select form-select-sm" data-req-choice aria-label="Requirement">
            <option value="">-- Select ID or document --</option>
            @foreach($setup['options'] as $group => $items)
                <optgroup label="{{ $group }}">@foreach($items as $item)<option value="{{ $item }}">{{ $item }}</option>@endforeach</optgroup>
            @endforeach
            <option value="__other">Others (type it)</option>
        </select>
        <select class="form-select form-select-sm" data-req-required aria-label="Required or optional"><option value="1">Required</option><option value="0">Optional</option></select>
        <select class="form-select form-select-sm" data-req-copy aria-label="Photocopy or original"><option value="photocopy">Photocopy</option><option value="original">Original</option></select>
        <input type="number" class="form-control form-control-sm" data-req-copies min="1" max="10" value="1" aria-label="Number of copies" title="Copies">
        <button type="button" class="btn btn-sm btn-outline-danger" data-req-remove aria-label="Remove requirement"><i class="bi bi-x-lg"></i></button>
        <input type="text" class="form-control form-control-sm" data-req-other maxlength="255" placeholder="Type the requirement" hidden>
        {{-- "Any valid ID": which IDs the office accepts for this service. Seniors see only these. --}}
        <div class="svc-ids" data-req-ids hidden>
            <input type="hidden" value="1" data-req-ids-sent>
            <div class="svc-ids-head">
                <strong>Accepted IDs</strong>
                <span class="svc-ids-quick">
                    <button type="button" class="btn btn-link btn-sm p-0" data-req-ids-set="all">All</button> ·
                    <button type="button" class="btn btn-link btn-sm p-0" data-req-ids-set="primary">Primary only</button> ·
                    <button type="button" class="btn btn-link btn-sm p-0" data-req-ids-set="none">None</button>
                </span>
            </div>
            <div class="svc-ids-rule" data-req-ids-rule></div>
            @foreach(\App\Services\RequirementDocuments::idGroups() as $group => $types)
                <fieldset class="svc-ids-group">
                    <legend>{{ $group }}</legend>
                    @foreach($types as $type)
                        <label class="svc-ids-item"><input type="checkbox" value="{{ $type }}" data-req-id data-primary="{{ in_array($type, \App\Services\RequirementDocuments::PRIMARY_IDS, true) ? '1' : '0' }}" checked> {{ $type }}</label>
                    @endforeach
                </fieldset>
            @endforeach
        </div>
    </div>
</template>
<template id="tierRowTemplate">
    <div class="svc-tier-row" data-tier-row>
        <input type="number" class="form-control form-control-sm" data-tier-age min="50" max="130" placeholder="Age" aria-label="Age">
        <input type="number" class="form-control form-control-sm" data-tier-to min="50" max="130" placeholder="To age" aria-label="To age">
        <input type="number" class="form-control form-control-sm" data-tier-amount min="0" step="0.01" placeholder="Amount (₱)" aria-label="Amount">
        <button type="button" class="btn btn-sm btn-outline-danger" data-tier-remove aria-label="Remove row"><i class="bi bi-x-lg"></i></button>
    </div>
</template>

<script>
(function () {
    const form = document.getElementById('serviceForm');
    const modalEl = document.getElementById('serviceModal');
    if (!form || !window.bootstrap) return;
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const $ = (sel) => form.querySelector(sel);
    const reqRows = $('[data-req-rows]');
    const tierRows = $('[data-tier-rows]');
    const ruleSelect = $('#svcAgeRule');

    function isCash() { return $('#svcTypeCash').checked; }

    function renumber() {
        reqRows.querySelectorAll('[data-req-row]').forEach((row, i) => {
            row.querySelector('[data-req-choice]').name = `requirements[${i}][choice]`;
            row.querySelector('[data-req-other]').name = `requirements[${i}][label]`;
            row.querySelector('[data-req-required]').name = `requirements[${i}][required]`;
            row.querySelector('[data-req-copy]').name = `requirements[${i}][copy_type]`;
            row.querySelector('[data-req-copies]').name = `requirements[${i}][copies]`;
            // Sent only for "Any valid ID"; a hidden list is left out.
            const ids = row.querySelector('[data-req-ids]');
            row.querySelectorAll('[data-req-id]').forEach(box => { box.name = ids.hidden ? '' : `requirements[${i}][accepted_ids][]`; });
            row.querySelector('[data-req-ids-sent]').name = ids.hidden ? '' : `requirements[${i}][ids_sent]`;
        });
        tierRows.querySelectorAll('[data-tier-row]').forEach((row, i) => {
            row.querySelector('[data-tier-age]').name = `tiers[${i}][age_from]`;
            row.querySelector('[data-tier-to]').name = `tiers[${i}][age_to]`;
            row.querySelector('[data-tier-amount]').name = `tiers[${i}][amount]`;
        });
    }
    function addReq(data = {}) {
        const row = document.getElementById('reqRowTemplate').content.firstElementChild.cloneNode(true);
        const choice = row.querySelector('[data-req-choice]');
        const other = row.querySelector('[data-req-other]');
        choice.value = data.choice || '';
        if (data.choice && choice.value !== data.choice) choice.value = '__other';
        other.value = choice.value === '__other' ? (data.label || '') : '';
        other.hidden = choice.value !== '__other';
        row.querySelector('[data-req-required]').value = data.required ?? '1';
        row.querySelector('[data-req-copy]').value = data.copy_type || 'photocopy';
        row.querySelector('[data-req-copies]').value = data.copies || 1;
        if (Array.isArray(data.accepted_ids)) {
            row.querySelectorAll('[data-req-id]').forEach(box => { box.checked = data.accepted_ids.includes(box.value); });
        }
        syncIds(row);
        reqRows.appendChild(row);
        renumber();
        return row;
    }
    const ANY_ID = @json(\App\Services\RequirementDocuments::ANY_VALID_ID);
    // Shows the accepted-ID list for "Any valid ID" and says what seniors will need.
    function syncIds(row) {
        const ids = row.querySelector('[data-req-ids]');
        ids.hidden = row.querySelector('[data-req-choice]').value !== ANY_ID;
        const boxes = [...row.querySelectorAll('[data-req-id]')];
        const primary = boxes.filter(box => box.checked && box.dataset.primary === '1').length;
        const secondary = boxes.filter(box => box.checked && box.dataset.primary !== '1').length;
        row.querySelector('[data-req-ids-rule]').textContent = !primary && !secondary ? 'Check at least one ID.'
            : !secondary ? 'Seniors need 1 of the checked IDs.'
            : !primary ? 'Seniors need 2 different checked IDs.'
            : 'Seniors need 1 checked primary ID, or 2 different checked secondary IDs.';
    }
    function addTier(data = {}) {
        const row = document.getElementById('tierRowTemplate').content.firstElementChild.cloneNode(true);
        row.querySelector('[data-tier-age]').value = data.age_from ?? '';
        row.querySelector('[data-tier-to]').value = data.age_to ?? '';
        row.querySelector('[data-tier-amount]').value = data.amount ?? '';
        tierRows.appendChild(row);
        renumber();
        layoutTiers();
        return row;
    }

    /** Which columns a row has: "To age" for age groups, "Amount" for cash incentives. */
    function layoutTiers() {
        const rule = ruleSelect.value;
        const withTo = rule === 'range';
        const withAmount = isCash();
        const cols = ['1fr', withTo ? '1fr' : null, withAmount ? '1.3fr' : null, '40px'].filter(Boolean).join(' ');
        const box = $('[data-age="tiers"]');
        box.style.setProperty('--tier-cols', cols);
        box.querySelectorAll('[data-col="to"], [data-tier-to]').forEach(el => { el.hidden = !withTo; if (el.tagName === 'INPUT') el.disabled = !withTo; });
        box.querySelectorAll('[data-col="amount"], [data-tier-amount]').forEach(el => { el.hidden = !withAmount; if (el.tagName === 'INPUT') el.disabled = !withAmount; });
        box.querySelector('[data-col="from"]').textContent = rule === 'range' ? 'From age' : (rule === 'brackets' ? 'First age of bracket' : 'Age');
        box.querySelectorAll('[data-tier-age]').forEach(el => { el.placeholder = rule === 'range' ? 'From age' : 'Age'; });
    }

    /** Shows the age fields that fit the type and the rule. */
    function refresh() {
        const cash = isCash();
        form.querySelectorAll('[data-cash-only]').forEach(el => { el.hidden = !cash; if (el.tagName === 'OPTION') el.disabled = !cash; });
        form.querySelectorAll('[data-standard-only]').forEach(el => { el.hidden = cash; });
        if (!cash && ruleSelect.value === 'brackets') ruleSelect.value = 'all';
        const rule = ruleSelect.value;
        const show = {
            flat: cash && rule === 'all',
            tiers: rule === 'specific' || rule === 'range' || rule === 'brackets',
            brackets: cash && rule === 'brackets',
        };
        form.querySelectorAll('[data-age]').forEach(el => {
            const on = !!show[el.dataset.age];
            el.hidden = !on;
            el.querySelectorAll('input').forEach(input => { input.disabled = !on; });
        });
        $('[data-tier-add-label]').textContent = { specific: 'Age', range: 'Age group', brackets: 'Bracket' }[rule] || 'Row';
        $('[data-tier-note]').textContent = {
            specific: 'Only at these exact ages (e.g. 80, 85, 90, 95, 100).',
            range: cash ? 'One amount per age group (e.g. 60-69, 70-79), given once in each group.' : 'Seniors in any of these age groups can apply (e.g. 60-69, 70-79).',
            brackets: 'Each bracket runs until the next one starts (85 and 90 = 85-89).',
        }[rule] || '';
        if (show.tiers && !tierRows.children.length) addTier();
        layoutTiers();
    }

    function fill(data) {
        form.reset();
        reqRows.innerHTML = '';
        tierRows.innerHTML = '';
        const editing = !!data.id;
        form.action = editing ? form.dataset.update.replace('__ID__', data.id) : form.dataset.store;
        form.querySelector('[name="_edit_id"]').value = data.id || '';
        modalEl.querySelector('[data-svc-heading]').textContent = editing ? 'Edit service' : 'Add service';
        const set = (name, value) => { const el = form.querySelector(`[name="${name}"]`); if (el && value !== undefined && value !== null) el.value = value; };
        ['subclass_id', 'title', 'office', 'description', 'source', 'location', 'processing_amount', 'processing_unit', 'claim_frequency', 'flat_amount', 'until_age', 'yearly_from', 'yearly_amount', 'apply_months_before'].forEach(name => set(name, data[name]));
        (data.service_type === 'age_incentive' ? $('#svcTypeCash') : $('#svcTypeStandard')).checked = true;
        ruleSelect.value = data.age_rule || 'all';
        refresh();
        tierRows.innerHTML = '';
        (data.tiers || []).forEach(addTier);
        const reqs = data.requirements && data.requirements.length ? data.requirements : [{}];
        reqs.forEach(addReq);
        refresh();
    }
    function open(data, back) {
        form.querySelector('[name="_back"]').value = back || '';
        fill(data);
        document.querySelectorAll('.modal.show').forEach(el => bootstrap.Modal.getInstance(el)?.hide());
        modal.show();
    }

    document.addEventListener('click', (event) => {
        const add = event.target.closest('[data-service-new]');
        const edit = event.target.closest('[data-service-edit]');
        if (add) open({ subclass_id: add.dataset.serviceNew, office: 'OSCA Office' }, add.dataset.serviceBack);
        if (edit) open(JSON.parse(edit.dataset.serviceEdit), edit.dataset.serviceBack);
    });
    $('[data-svc-cancel]').addEventListener('click', () => {
        const back = form.querySelector('[name="_back"]').value;
        modal.hide();
        if (back && document.querySelector(back)) bootstrap.Modal.getOrCreateInstance(document.querySelector(back)).show();
    });
    $('[data-req-add]').addEventListener('click', () => addReq().querySelector('[data-req-choice]').focus());
    $('[data-tier-add]').addEventListener('click', () => addTier().querySelector('[data-tier-age]').focus());
    form.addEventListener('change', (event) => {
        if (event.target.matches('[name="service_type"], #svcAgeRule')) refresh();
        if (event.target.matches('[data-req-id]')) syncIds(event.target.closest('[data-req-row]'));
        if (event.target.matches('[data-req-choice]')) {
            syncIds(event.target.closest('[data-req-row]'));
            renumber();
            const other = event.target.closest('[data-req-row]').querySelector('[data-req-other]');
            other.hidden = event.target.value !== '__other';
            if (!other.hidden) other.focus();
        }
    });
    form.addEventListener('click', (event) => {
        const quick = event.target.closest('[data-req-ids-set]');
        if (quick) {
            const row = quick.closest('[data-req-row]');
            row.querySelectorAll('[data-req-id]').forEach(box => {
                box.checked = quick.dataset.reqIdsSet === 'all' || (quick.dataset.reqIdsSet === 'primary' && box.dataset.primary === '1');
            });
            syncIds(row);
        }
        const removeReq = event.target.closest('[data-req-remove]');
        if (removeReq && reqRows.children.length > 1) { removeReq.closest('[data-req-row]').remove(); renumber(); }
        const removeTier = event.target.closest('[data-tier-remove]');
        if (removeTier) { removeTier.closest('[data-tier-row]').remove(); renumber(); }
    });

    // "Others" on the classification list shows a text field.
    document.querySelectorAll('[data-other-toggle]').forEach(select => {
        const target = document.querySelector(select.dataset.otherToggle);
        const sync = () => { target.hidden = select.value !== '__other'; };
        select.addEventListener('change', () => {
            sync();
            const icon = select.selectedOptions[0]?.dataset.icon;
            const radio = icon && document.getElementById('addIcon-' + icon);
            if (radio) radio.checked = true;
        });
        sync();
    });

    // After saving (or a mistake), open the pop-up the Head was working in.
    @if(old('_modal') === 'serviceModal')
        @php
            $oldService = [
                'id' => old('_edit_id'), 'subclass_id' => old('subclass_id'), 'title' => old('title'), 'office' => old('office'),
                'description' => old('description'), 'source' => old('source'), 'location' => old('location'), 'service_type' => old('service_type'),
                'processing_amount' => old('processing_amount'), 'processing_unit' => old('processing_unit'),
                'age_rule' => old('age_rule'), 'claim_frequency' => old('claim_frequency'),
                'flat_amount' => old('flat_amount'), 'until_age' => old('until_age'), 'yearly_from' => old('yearly_from'),
                'yearly_amount' => old('yearly_amount'), 'apply_months_before' => old('apply_months_before'),
                'tiers' => array_values(old('tiers', [])), 'requirements' => array_values(old('requirements', [])),
            ];
        @endphp
        open(@json($oldService), @json(old('_back')));
    @elseif($reopen && $reopen !== 'serviceModal')
        const again = document.getElementById(@json($reopen));
        if (again) bootstrap.Modal.getOrCreateInstance(again).show();
    @endif
})();
</script>
@endif
