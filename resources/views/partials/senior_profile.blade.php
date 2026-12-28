{{--
    The one senior profile view every admin sees (Head, Encoder, Barangay), in the
    pop-up from the masterlist and on the full profile page. Data comes from
    App\Services\SeniorProfileData::for($senior).

    $frame = true when shown inside the pop-up: nothing is edited there; edit and
    document actions open as full pages (with the sidebar).
--}}
@php
    $frame = $frame ?? false;
    $role = session('role');
    $linkTarget = $frame ? ' target="_top"' : '';
    $fullName = trim($senior->last_name . ', ' . $senior->first_name . ' ' . ($senior->middle_name ?? ''));
    $age = $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate)->age : ($senior->age ?? null);

    $actions = [];
    if ($role === 'encoder') {
        $actions[] = ['Edit information', 'bi-pencil-square', route('admin.encoder.senior_management.edit.pending.form', $senior->id), 'btn-success'];
        $actions[] = ['Application review', 'bi-clipboard-check', route('admin.encoder.senior_management.application.show', $senior->id), 'btn-outline-secondary'];
    } elseif ($role === 'barangay_admin') {
        $actions[] = ['Edit information', 'bi-pencil-square', route('barangay.seniors.edit', $senior->id), 'btn-success'];
        $actions[] = ['Print registration form', 'bi-file-earmark-text', route('barangay.seniors.print', $senior->id), 'btn-outline-secondary'];
    }
    if (in_array($role, ['head_admin', 'encoder', 'barangay_admin'], true)) {
        $actions[] = ['Health Profile', 'bi-clipboard2-pulse', route('admin.health-profile.show', ['seniorId' => $senior->id, 'frame' => $frame ? 1 : null]), 'btn-outline-secondary', true];
    }
    // Things to ask or check with the senior on the next visit or call.
    $canRecord = !$frame && in_array($role, ['barangay_admin', 'encoder'], true);
    $followUps = [];
    $ipValue = $senior->ip_status ?? null;
    // Where the IP / PhilHealth record boxes are shown (Barangay, Encoder), they already say what to ask.
    if ($canRecord) {
        // listed by the record boxes below
    } elseif (empty($ipValue)) {
        $followUps[] = ['bi-people', 'Ask if they belong to an Indigenous People (IP) group, then record it with proof.'];
    } elseif ($ipValue === 'Yes' && empty($senior->ip_verified_at)) {
        $followUps[] = ['bi-people', 'IP was stated at registration but is not verified yet. Check the supporting proof.'];
    }
    if (!$canRecord && \App\Services\PhilHealthAdvice::ready()) {
        $phValue = $senior->has_philhealth ?? null;
        if ($phValue === null || $phValue === '') {
            $followUps[] = ['bi-hospital', 'Ask if they have PhilHealth, then record it.'];
        } elseif ($phValue === 'No') {
            $phService = \App\Services\PhilHealthAdvice::service();
            $followUps[] = ['bi-hospital', 'No PhilHealth yet. Recommend applying' . ($phService ? ' through "' . $phService['title'] . '" in Services' : '') . '.'];
        }
    }
    if (blank($senior->phone ?? null)) {
        $followUps[] = ['bi-telephone', 'No contact number on record. Ask for a phone number (theirs or a family member\'s).'];
    }
    if (blank($senior->birthplace ?? null)) {
        $followUps[] = ['bi-geo-alt', 'Place of birth is missing. Ask and add it to the record.'];
    }

    $actions[] = ['Arrange & print documents', 'bi-printer', route('admin.seniors.documents', $senior->id), 'btn-outline-secondary'];
    if (in_array(session('role'), ['head_admin', 'encoder', 'barangay_admin'], true) && \Illuminate\Support\Facades\Route::has('admin.seniors.emergency_card')) {
        $actions[] = ['Emergency card', 'bi-person-vcard', route('admin.seniors.emergency_card', $senior->id), 'btn-outline-secondary'];
    }
@endphp

@once
<style>
    .sp-wrap { color: var(--os-text, #26372D); }
    .sp-issued { display: flex; flex-wrap: wrap; gap: 6px 8px; align-items: center; margin-top: 4px; }
    .sp-issued-edit { padding: 1px 8px; border: 1px solid rgba(255,255,255,.45); border-radius: 999px; background: transparent; color: inherit; font-size: .78rem; font-weight: 700; }
    .sp-issued-form { display: flex; gap: 6px; align-items: center; }
    .sp-issued-form[hidden] { display: none; }
    .sp-issued-form .form-control { width: 160px; }
    .sp-issued-msg { flex-basis: 100%; font-size: .82rem; font-weight: 700; color: #ffe29a; }
    .sp-issued-msg.is-error { color: #ffc9c9; }
    .sp-issued-check { display: inline-flex; align-items: center; gap: 4px; padding: 1px 9px; border-radius: 999px; background: #ffe29a; color: #5b3a00; font-size: .76rem; font-weight: 800; }
    .sp-issued-view { color: #ffe29a; font-size: .8rem; font-weight: 700; text-decoration: underline; }
    .sp-issued-confirm { display: inline; margin: 0; }
    .sp-issued-confirm button { padding: 1px 10px; border: 0; border-radius: 999px; background: #ffe29a; color: #3b2a00; font-size: .78rem; font-weight: 800; }
    .sp-head {
        position: relative; overflow: hidden;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px;
        background:
            radial-gradient(90% 160% at 100% 0%, rgba(212, 154, 58, .28) 0%, rgba(212, 154, 58, 0) 55%),
            radial-gradient(60% 120% at 0% 100%, rgba(255, 255, 255, .08) 0%, rgba(255, 255, 255, 0) 60%),
            linear-gradient(135deg, var(--os-forest, #123B2A) 0%, var(--os-forest-2, #1B4A35) 100%);
        color: #fff; border-radius: 18px; padding: 20px 22px; margin-bottom: 14px;
        border-bottom: 4px solid var(--os-amber, #D49A3A);
        box-shadow: 0 14px 30px rgba(18, 59, 42, .22);
    }
    .sp-head::after {
        content: ""; position: absolute; right: -40px; bottom: -60px; width: 220px; height: 220px; border-radius: 50%;
        border: 28px solid rgba(255, 255, 255, .05); pointer-events: none;
    }
    .sp-kicker { font-size: .78rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: var(--os-amber, #D49A3A); }
    .sp-id { position: relative; z-index: 1; display: flex; align-items: center; gap: 14px; min-width: 0; }
    .sp-name { font-size: 1.25rem; font-weight: 800; margin: 0; line-height: 1.25; color: #fff; }
    .sp-meta { font-size: .9rem; color: rgba(255,255,255,.82); margin-top: 3px; }
    .sp-meta strong { color: #fff; }
    .sp-stats { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .sp-stat { position: relative; z-index: 1; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.18); border-radius: 14px; padding: 8px 14px; text-align: center; min-width: 92px; backdrop-filter: blur(2px); }
    a.sp-stat { color: inherit; text-decoration: none; cursor: pointer; transition: background .15s ease, transform .15s ease; user-select: none; }
    a.sp-stat:hover, a.sp-stat:focus-visible { background: rgba(255,255,255,.2); transform: translateY(-1px); }
    #sp-services, #sp-conditions, #sp-assistance { scroll-margin-top: 90px; }
    .sp-card.sp-flash { box-shadow: 0 0 0 3px var(--os-amber, #D49A3A); transition: box-shadow .3s ease; }
    .sp-stat i { display: block; color: var(--os-amber, #D49A3A); font-size: 1rem; margin-bottom: 2px; }
    .sp-stat b { display: block; font-size: 1.25rem; color: #fff; line-height: 1.1; }
    .sp-stat span { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; font-weight: 700; color: rgba(255,255,255,.85); }
    .sp-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
    .sp-actions .btn { font-weight: 700; border-radius: 999px; padding: 6px 14px; }
    .sp-actions .btn-outline-secondary { background: #fff; }
    .sp-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-top: 14px; }
    .sp-card { background: #fff; border: 1px solid var(--os-border, #E4DED0); border-radius: 16px; overflow: hidden; box-shadow: 0 4px 14px rgba(18, 59, 42, .06); }
    .sp-card-title { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 1rem; padding: 12px 16px; border-bottom: 1px solid var(--os-border, #E4DED0); color: var(--os-forest, #123B2A); background: linear-gradient(180deg, var(--os-ivory-2, #FBF9F4), #fff); }
    .sp-card-title > i { width: 32px; height: 32px; border-radius: 10px; display: inline-grid; place-items: center; background: var(--os-forest, #123B2A); color: var(--os-amber, #D49A3A); font-size: .95rem; margin: 0 !important; }
    #follow-up .sp-card-title > i { background: var(--os-amber, #D49A3A); color: #fff; }
    .sp-card-body { padding: 12px 16px; }
    .sp-table { width: 100%; font-size: .9rem; }
    .sp-table th { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; color: var(--os-text-2, #68756C); padding: 6px 4px; border-bottom: 1px solid var(--os-border, #E4DED0); }
    .sp-table td { padding: 8px 4px; border-bottom: 1px solid var(--os-beige, #EAE6DC); }
    .sp-table tr:last-child td { border-bottom: 0; }
    .sp-empty { color: var(--os-text-2, #68756C); font-size: .9rem; padding: 8px 0; }
    .sp-timeline { list-style: none; margin: 0; padding: 0; max-height: 340px; overflow-y: auto; }
    .sp-timeline li { position: relative; padding: 0 0 12px 18px; border-left: 2px solid var(--os-beige, #EAE6DC); margin-left: 5px; }
    .sp-timeline li::before { content: ""; position: absolute; left: -7px; top: 3px; width: 12px; height: 12px; border-radius: 50%; background: var(--os-info, #2F6690); border: 2px solid #fff; }
    .sp-timeline li.is-success::before { background: var(--os-success, #287A49); }
    .sp-timeline li.is-warning::before { background: var(--os-warning, #B7791F); }
    .sp-t-title { font-weight: 700; font-size: .92rem; }
    .sp-t-date { font-size: .78rem; color: var(--os-text-2, #68756C); }
    .sp-t-text { font-size: .86rem; color: var(--os-text-soft, #3A4A40); word-break: break-word; }
    /* Square photo (or initials placeholder), like the polaroids. */
    .sp-photo.osca-avatar { border-radius: 14px !important; object-fit: cover; }
    .sp-follow { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
    .sp-follow li { display: flex; gap: 10px; align-items: flex-start; background: var(--os-warning-soft, #FBF1DE); border-radius: 10px; padding: 10px 12px; font-size: .92rem; }
    .sp-follow i { color: var(--os-warning, #B7791F); margin-top: 2px; }
    @media (max-width: 768px) {
        .sp-grid { grid-template-columns: 1fr; }
        .sp-head { padding: 14px; }
        .sp-name { font-size: 1.08rem; }
        .sp-photo.osca-avatar { width: 76px !important; height: 76px !important; }
        .sp-stats { width: 100%; }
        .sp-stat { flex: 1 1 0; min-width: 0; }
        .sp-actions .btn { flex: 1 1 auto; }
    }
</style>
@endonce

<div class="sp-wrap">
    @foreach(['success', 'status'] as $flashKey)
        @if(session($flashKey))
            <div class="alert alert-success d-flex align-items-center gap-2 mb-3"><i class="bi bi-check-circle-fill"></i> {{ session($flashKey) }}</div>
        @endif
    @endforeach

    <div class="sp-head">
        <div class="sp-id">
            @include('partials.senior_avatar', ['seniorId' => $senior->id, 'name' => $senior->first_name . ' ' . $senior->last_name, 'size' => 104, 'class' => 'osca-avatar-on-dark sp-photo'])
            <div class="min-w-0" style="position: relative; z-index: 1;">
                <div class="sp-kicker">Senior Citizen Profile</div>
                <h2 class="sp-name">{{ $fullName }}</h2>
                <div class="sp-meta">
                    OSCA ID: <strong>{{ $senior->osca_id_no ?: 'Not yet assigned' }}</strong>
                    · {{ $barangayName ?: 'Barangay not specified' }}
                    @if($age) · {{ $age }} years old @endif
                </div>
                @if(filled($senior->osca_id_no ?? null))
                    @php
                        $idIssued = \App\Services\SeniorDigitalId::issuedOn($senior);
                        $canSetIssued = in_array($role, ['encoder', 'barangay_admin'], true) && \Illuminate\Support\Facades\Schema::hasColumn('seniors', 'osca_id_issued_on');
                        // Typed in by the senior: compare with the uploaded copy, then confirm or correct.
                        $issuedToCheck = !empty($senior->osca_id_issued_on_to_check) && !empty($senior->osca_id_issued_on);
                        $oscaIdCopy = $issuedToCheck
                            ? \Illuminate\Support\Facades\DB::table('senior_documents')->where('senior_id', $senior->id)->where('doc_type', 'OSCA ID')->orderByDesc('id')->value('id')
                            : null;
                    @endphp
                    <div class="sp-meta sp-issued">
                        ID Date Issued: <strong>{{ $idIssued ? \Carbon\Carbon::parse($idIssued)->format('M d, Y') : 'Not recorded' }}</strong>
                        @if($issuedToCheck)
                            <span class="sp-issued-check" title="Given by the senior with the uploaded copy of the OSCA ID"><i class="bi bi-hourglass-split"></i> To check</span>
                            @if($oscaIdCopy)
                                <a class="sp-issued-view" href="{{ route('admin.seniors.documents.view', [$senior->id, $oscaIdCopy]) }}" target="_blank" rel="noopener">View uploaded ID</a>
                            @endif
                            @if($canSetIssued)
                                <form method="POST" action="{{ route('admin.seniors.osca_id_issued', $senior->id) }}" class="sp-issued-confirm">
                                    @csrf
                                    <input type="hidden" name="confirm" value="1">
                                    <button type="submit" title="The date matches the uploaded OSCA ID"><i class="bi bi-check2"></i> Confirm</button>
                                </form>
                            @endif
                        @endif
                        @if($canSetIssued)
                            <button type="button" class="sp-issued-edit" onclick="this.nextElementSibling.hidden = !this.nextElementSibling.hidden" title="Record or correct the Date Issued on the physical ID"><i class="bi bi-pencil"></i> {{ $idIssued ? 'Correct' : 'Record' }}</button>
                            <form method="POST" action="{{ route('admin.seniors.osca_id_issued', $senior->id) }}" class="sp-issued-form" @unless($errors->has('osca_id_issued_on')) hidden @endunless>
                                @csrf
                                <input type="date" name="osca_id_issued_on" value="{{ old('osca_id_issued_on', $idIssued ? substr((string) $idIssued, 0, 10) : '') }}" max="{{ today()->toDateString() }}" class="form-control form-control-sm" required>
                                <button type="submit" class="btn btn-sm btn-warning">Save</button>
                            </form>
                        @endif
                        @error('osca_id_issued_on')<div class="sp-issued-msg is-error">{{ $message }}</div>@enderror
                        @if(session('status') && str_starts_with((string) session('status'), 'Date Issued'))<div class="sp-issued-msg">{{ session('status') }}</div>@endif
                    </div>
                @endif
                <div class="mt-2"><x-status-badge :status="$senior->status ?? 'Pending'" /></div>
            </div>
        </div>
        <div class="sp-stats">
            <a href="#sp-services" class="sp-stat" data-sp-jump title="Go to Service Applications"><i class="bi bi-clipboard2-check"></i><b>{{ $serviceHistory->count() }}</b><span>Services</span></a>
            <a href="#sp-conditions" class="sp-stat" data-sp-jump title="Go to Health Conditions"><i class="bi bi-heart-pulse"></i><b>{{ $illnesses->count() }}</b><span>Conditions</span></a>
            <a href="#sp-assistance" class="sp-stat" data-sp-jump title="Go to Assistance Received"><i class="bi bi-handbag"></i><b>{{ $assistances->count() }}</b><span>Assistance</span></a>
        </div>
    </div>

    <div class="sp-actions">
        @foreach($actions as $action)
            @php [$label, $icon, $url, $tone] = $action; $inFrame = $action[4] ?? false; @endphp
            <a href="{{ $url }}" class="btn btn-sm {{ $tone }}"{!! $inFrame ? '' : $linkTarget !!}><i class="bi {{ $icon }} me-1"></i>{{ $label }}</a>
        @endforeach
    </div>

    @include('partials.senior_transfer_flag', ['senior' => $senior])
    @include('partials.senior_possible_duplicate_flag', ['senior' => $senior])
    @include('partials.senior_registration_details', ['senior' => $senior])

    <div class="sp-grid">
        <div class="sp-card" id="sp-conditions">
            <div class="sp-card-title"><i class="bi bi-heart-pulse"></i> Health Conditions</div>
            <div class="sp-card-body">
                @if($illnesses->isNotEmpty())
                    <table class="sp-table">
                        <thead><tr><th>Illness / Condition</th><th class="text-center">Under treatment</th></tr></thead>
                        <tbody>
                            @foreach($illnesses as $illness)
                                <tr>
                                    <td class="fw-semibold">{{ $illness->illness_name }}</td>
                                    <td class="text-center"><x-status-badge :status="in_array($illness->treatment_status ?? null, ['Oo', 'Yes'], true) ? 'Yes' : 'No'" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="sp-empty">No health conditions recorded.</div>
                @endif
            </div>
        </div>

        <div class="sp-card" id="sp-assistance">
            <div class="sp-card-title"><i class="bi bi-handbag"></i> Assistance Received</div>
            <div class="sp-card-body">
                @if($assistances->isNotEmpty())
                    <table class="sp-table">
                        <thead><tr><th>Assistance</th><th class="text-center">Gov't</th><th class="text-center">NGO</th></tr></thead>
                        <tbody>
                            @foreach($assistances as $assist)
                                <tr>
                                    <td class="fw-semibold">{{ $assist->assistance_type }}</td>
                                    <td class="text-center">{!! !empty($assist->received_gov) ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<span class="text-muted">—</span>' !!}</td>
                                    <td class="text-center">{!! !empty($assist->received_ngo) ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<span class="text-muted">—</span>' !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="sp-empty">No assistance records.</div>
                @endif
            </div>
        </div>

        <div class="sp-card" id="sp-services">
            <div class="sp-card-title"><i class="bi bi-clipboard2-check"></i> Service Applications</div>
            <div class="sp-card-body">
                @if($serviceHistory->isNotEmpty())
                    <ul class="sp-timeline">
                        @foreach($serviceHistory as $item)
                            <li class="is-success">
                                <div class="sp-t-title">{{ $item->service_name ?? 'Service application' }}</div>
                                <div class="sp-t-date">{{ \Carbon\Carbon::parse($item->created_at)->format('M d, Y g:i A') }}</div>
                                <div class="sp-t-text"><x-status-badge :status="$item->status ?? 'Submitted'" />
                                    @if(!empty($item->reject_reason)) <span class="ms-1">{{ $item->reject_reason }}</span> @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="sp-empty">No service applications yet.</div>
                @endif
            </div>
        </div>

        @include('partials.senior_profile_extras')

        <div class="sp-card">
            <div class="sp-card-title"><i class="bi bi-clock-history"></i> Activity &amp; Changes</div>
            <div class="sp-card-body">
                @if($activityHistory->isNotEmpty())
                    <ul class="sp-timeline">
                        @foreach($activityHistory as $item)
                            <li class="is-{{ $item['tone'] }}">
                                <div class="sp-t-title">{{ $item['title'] }}</div>
                                <div class="sp-t-date">
                                    {{ \Carbon\Carbon::parse($item['date'])->format('M d, Y g:i A') }}
                                    @if(!empty($item['by'])) · by <strong>{{ $item['by'] }}</strong> @endif
                                </div>
                                <div class="sp-t-text">{{ $item['description'] }}</div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="sp-empty">No changes recorded yet.</div>
                @endif
            </div>
        </div>
    </div>

    <div class="sp-card mt-3" id="follow-up">
        <div class="sp-card-title"><i class="bi bi-chat-square-text"></i> Follow up with the senior</div>
        <div class="sp-card-body">
            @if($followUps)
                <ul class="sp-follow">
                    @foreach($followUps as [$icon, $text])
                        <li><i class="bi {{ $icon }}"></i><span>{{ $text }}</span></li>
                    @endforeach
                </ul>
            @elseif(!$canRecord)
                <div class="sp-empty"><i class="bi bi-check-circle text-success me-1"></i> Nothing to follow up right now.</div>
            @endif
            @if($canRecord)
                {{-- The Barangay and Encoder record the answers here. --}}
                <div class="{{ $followUps ? 'mt-3' : '' }}">
                    @include('partials.senior_ip_status', ['senior' => $senior, 'showActions' => $role === 'encoder'])
                    @include('partials.senior_philhealth', ['senior' => $senior])
                </div>
            @endif
        </div>
    </div>
</div>
@once
<script>
    // Number boxes in the header: scroll to their section (works in the page and in the pop-up) and mark it briefly.
    document.addEventListener('click', function (event) {
        var jump = event.target.closest('[data-sp-jump]');
        if (!jump) return;
        var target = document.querySelector(jump.getAttribute('href'));
        if (!target) return;
        event.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        target.classList.add('sp-flash');
        setTimeout(function () { target.classList.remove('sp-flash'); }, 1400);
    });
</script>
@endonce
