@extends('layouts.senior')

@section('title', __('My Profile'))
@section('page_title', __('My Profile'))
@section('page_subtitle', __('Personal information'))
@unless(\App\Services\SeniorFamilyAccess::isFamilySession())
@section('page_actions')
    <a href="{{ route('senior.profile.edit') }}" class="sc-btn"><i class="bi bi-pencil"></i> {{ __('Edit Profile') }}</a>
@endsection
@endunless

@php
    $familySession = \App\Services\SeniorFamilyAccess::isFamilySession();
    $profilePhoto = \App\Models\Senior::profilePhotoPath($senior->id);
    $profilePhotoUrl = $profilePhoto ? \App\Services\SeniorFiles::url($profilePhoto) : null;
    // An empty detail: "Wala pa · Idagdag" with a link to the edit page, instead of "N/A".
    $blank = $familySession
        ? '<span class="sc-blank">' . e(__('None yet')) . '</span>'
        : '<span class="sc-blank">' . e(__('None yet')) . ' · <a href="' . e(route('senior.profile.edit')) . '">' . e(__('Add')) . '</a></span>';
    $show = fn ($value) => filled($value) ? e($value) : $blank;
@endphp

@section('content')
    @if(!empty($pendingChange) && $pendingChange->status === 'pending')
        <div class="sc-notice tone-info" role="status">
            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
            <div><strong class="d-block">{{ __('Your new contact details are waiting for approval') }}</strong>{{ __('OSCA will update your record once it is approved.') }}</div>
        </div>
    @elseif(!empty($pendingChange) && $pendingChange->status === 'rejected' && \Illuminate\Support\Carbon::parse($pendingChange->reviewed_at)->gt(now()->subDays(14)))
        <div class="sc-notice" role="status">
            <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
            <div><strong class="d-block">{{ __('Your contact details change was not approved') }}</strong>{{ __('Reason') }}: {{ $pendingChange->review_notes }}</div>
        </div>
    @endif

    <section class="sc-card sc-profile-hero">
        @include('partials.senior_avatar', ['seniorId' => $senior->id, 'name' => $full_name, 'size' => 96])
        <div class="flex-grow-1">
            <h2>{{ $full_name }}</h2>
            <div class="sc-profile-meta">
                @include('senior.partials.status_badge', ['status' => $senior->status ?? 'Pending', 'label' => null])
                <span><i class="bi bi-geo-alt"></i> {{ __('Barangay') }} {{ $barangay_name }}</span>
                <span><i class="bi bi-person-vcard"></i> {{ __('OSCA ID No.') }} {{ ($senior->osca_id_no ?? null) ?: __('None yet') }}</span>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 sc-inline">
            @include('senior.partials.digital_id', ['senior' => $senior, 'buttonClass' => 'sc-btn small'])
            @if($profilePhotoUrl)
                <a href="{{ $profilePhotoUrl }}" target="_blank" rel="noopener" class="sc-btn outline small"><i class="bi bi-eye"></i> {{ __('View photo') }}</a>
                <a href="{{ $profilePhotoUrl }}" download class="sc-btn outline small"><i class="bi bi-download"></i> {{ __('Download') }}</a>
            @endif
        </div>
    </section>

    <div class="sc-grid-2">
        <section class="sc-card mb-0">
            <div class="sc-card-head"><h2><i class="bi bi-person"></i> {{ __('Personal Information') }}</h2></div>
            <dl class="sc-dl">
                <div><dt>{{ __('Full Name') }}</dt><dd>{{ $full_name }}</dd></div>
                <div><dt>{{ __('Birthdate') }}</dt><dd>@if(!empty($senior->birthdate)){{ \Carbon\Carbon::parse($senior->birthdate)->format('F d, Y') }} <span class="text-muted">({{ \Carbon\Carbon::parse($senior->birthdate)->age }} {{ __('yrs') }})</span>@else{!! $blank !!}@endif</dd></div>
                <div><dt>{{ __('Birthplace') }}</dt><dd>{!! $show($senior->birthplace ?? null) !!}</dd></div>
                <div><dt>{{ __('Sex') }}</dt><dd>{!! $show($senior->gender ?? null) !!}</dd></div>
                <div><dt>{{ __('Civil Status') }}</dt><dd>{!! $show($senior->civil_status ?? null) !!}</dd></div>
                @if(filled($senior->spouse_name ?? null) || in_array($senior->civil_status ?? null, ['Married', 'May asawa', 'Married / May Asawa'], true))<div><dt>{{ __('Spouse Name') }}</dt><dd>{!! $show($senior->spouse_name ?? null) !!}</dd></div>@endif
            </dl>
        </section>

        <section class="sc-card mb-0">
            <div class="sc-card-head">
                <h2><i class="bi bi-telephone"></i> {{ __('Contact and Address') }}</h2>
            </div>
            <dl class="sc-dl">
                <div><dt>{{ __('Email') }}</dt><dd>{!! $show($senior->email ?? null) !!}</dd></div>
                <div><dt>{{ __('Contact Number') }}</dt><dd>{!! $show($senior->phone ?? null) !!}</dd></div>
                <div><dt>{{ __('Barangay') }}</dt><dd>{{ $barangay_name }}</dd></div>
                <div><dt>{{ __('Sitio / Zone') }}</dt><dd>{!! $show($sitio_zone->name ?? null) !!}</dd></div>
            </dl>
        </section>

        <section class="sc-card mb-0">
            <div class="sc-card-head"><h2><i class="bi bi-briefcase"></i> {{ __('Socio-Economic Status') }}</h2></div>
            <dl class="sc-dl">
                <div><dt>{{ __('Education') }}</dt><dd>{!! $show($senior->education_level ?? null) !!}</dd></div>
                @if(!empty($senior->annual_income))<div><dt>{{ __('Annual Income') }}</dt><dd>{{ $senior->annual_income }}</dd></div>@endif

                @if(!empty($senior->receives_pension))<div><dt>{{ __('Pension') }}</dt><dd>{{ __($senior->receives_pension === 'Oo' ? 'Yes' : 'No') }}@if($senior->receives_pension === 'Oo' && !empty($senior->pension_source)) <span class="text-muted">({{ $senior->pension_source }})</span>@endif</dd></div>@endif

                <div><dt>{{ __('Skills') }}</dt><dd>{!! $show($senior->skills ?? null) !!}</dd></div>
            </dl>
        </section>

        <section class="sc-card mb-0">
            <div class="sc-card-head"><h2><i class="bi bi-heart-pulse"></i> {{ __('Illnesses') }} · {{ __('Assistance') }}</h2></div>
            <ul class="sc-list">
                @forelse($illnesses as $ill)
                    <li><span class="sc-list-icon"><i class="bi bi-bandaid"></i></span><span class="sc-list-body"><strong>{{ $ill->illness_name }}</strong></span></li>
                @empty
                    <li class="text-muted">{{ __('No illnesses recorded.') }}</li>
                @endforelse
                @forelse($assistances as $asst)
                    <li><span class="sc-list-icon"><i class="bi bi-hand-thumbs-up"></i></span><span class="sc-list-body"><strong>{{ $asst->assistance_type }}</strong></span></li>
                @empty
                    <li class="text-muted">{{ __('No assistance recorded.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>

    @include('senior.partials.doc_slot_styles')
    <section class="sc-card mt-3" id="my-documents">
        <div class="sc-card-head d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2><i class="bi bi-folder2-open"></i> {{ __('My Documents') }}</h2>
            {{-- With no documents yet, the empty message below has the only Add button. --}}
            @if($documents->isNotEmpty())
                <button type="button" class="sc-btn small" data-sc-open="addDocumentDialog"><i class="bi bi-plus-lg"></i> {{ __('Add document') }}</button>
            @endif
        </div>
        <p class="sc-help">{{ __('Keep your IDs and documents here. When you apply for a service, the saved ones are used, so you do not upload them again. Bring the originals that the office asks for.') }}</p>

        @php
            $docsSvc = \App\Services\RequirementDocuments::class;
            // The back of a card goes with its front: one item per card, with "Harap" and "Likod".
            $docItems = [];
            $openFronts = [];
            foreach ($documents->sortBy('id') as $doc) {
                $docType = (string) ($doc->doc_type ?? '');
                $isBack = $docsSvc::isBack($docType);
                $frontType = $isBack ? substr($docType, 0, -strlen($docsSvc::BACK_SUFFIX)) : $docType;
                if ($isBack && isset($openFronts[$frontType]) && !isset($docItems[$openFronts[$frontType]]['back'])) {
                    $docItems[$openFronts[$frontType]]['back'] = $doc;
                    continue;
                }
                $docItems[$doc->id] = ['type' => $frontType, 'front' => $isBack ? null : $doc, 'back' => $isBack ? $doc : null, 'main' => $doc];
                if (!$isBack) {
                    $openFronts[$frontType] = $doc->id;
                }
            }
            $docItems = array_reverse($docItems);
            $oscaDateAsk = \App\Http\Controllers\SeniorPortalController::oscaIdDateMissing((int) $senior->id)
                && \App\Http\Controllers\SeniorPortalController::hasOscaIdCopy((int) $senior->id);
            // The front of the saved OSCA ID copy: its Date Issued is read in the browser to fill the date for the senior.
            $oscaCopy = $oscaDateAsk ? $documents->first(fn ($d) => in_array($d->doc_type, ['OSCA ID', 'Valid ID' . $docsSvc::SUBTYPE_SEPARATOR . \App\Http\Controllers\SeniorPortalController::OSCA_ID_CARD_TYPE], true)
                && preg_match('/\.(jpe?g|png)$/i', (string) $d->file_path)) : null;
        @endphp
        @if($oscaDateAsk)
            <div class="sc-notice tone-gold" role="note">
                <i class="bi bi-calendar-plus" aria-hidden="true"></i>
                <div class="flex-grow-1"><strong class="d-block">{{ __('Your OSCA ID has no Date Issued yet') }}</strong>{{ __('Type the date written on your OSCA ID so it shows on your digital ID.') }}
                    <div class="mt-2"><button type="button" class="sc-btn small" data-sc-open="oscaDateDialog"><i class="bi bi-calendar-plus"></i> {{ __('Add date') }}</button></div></div>
            </div>
        @endif

        @if($documents->count())
            <ul class="sc-docs">
                @foreach($docItems as $item)
                    @php
                        $doc = $item['main'];
                        $frontType = $item['type'];
                        $isValidId = str_starts_with($frontType, 'Valid ID' . $docsSvc::SUBTYPE_SEPARATOR);
                        $idName = $isValidId ? explode($docsSvc::SUBTYPE_SEPARATOR, $frontType, 2)[1] : null;
                        $isCard = $item['back'] !== null || $isValidId || $frontType === 'OSCA ID';
                        $savedOn = $doc->uploaded_at ?? $doc->created_at ?? null;
                        $check = str_starts_with((string) ($doc->document_category ?? ''), 'check:') ? substr($doc->document_category, 6) : '';
                        $match = str_contains($check, ':') ? substr($check, strpos($check, ':') + 1) : '';
                        $expires = !empty($item['front']->id_expiry ?? null) ? \Carbon\Carbon::parse($item['front']->id_expiry) : null;
                    @endphp
                    <li class="sc-docs-item">
                        <span class="sc-docs-icon"><i class="bi {{ $isCard ? 'bi-person-vcard' : ($frontType === 'ID Photo' ? 'bi-person-square' : 'bi-file-earmark-text') }}" aria-hidden="true"></i></span>
                        <div class="sc-docs-main">
                            <strong class="sc-docs-name">{{ $idName ?? __($frontType ?: 'Document') }}</strong>
                            <div class="sc-docs-meta">
                                @if($isValidId)
                                    @php $idCategory = $docsSvc::idCategory($idName); @endphp
                                    <span class="sc-pill {{ $idCategory === 'primary' ? 'tone-green' : 'tone-teal' }}">{{ $idCategory === 'primary' ? __('Primary ID') : __('Secondary ID') }}</span>
                                @endif
                                @if($match === 'matched')
                                    <span class="sc-doc-check is-matched"><i class="bi bi-check2"></i> {{ __('Matches your record') }}</span>
                                @elseif($match === 'partial')
                                    <span class="sc-doc-check is-partial">{{ __('Partly matches, OSCA will check') }}</span>
                                @elseif($check === '')
                                    <span class="sc-doc-check is-none">{{ __('OSCA will check') }}</span>
                                @endif
                                @if($savedOn)<span class="sc-docs-date">{{ \Carbon\Carbon::parse($savedOn)->format('M d, Y') }}</span>@endif
                            </div>
                            @if($expires)
                                @if($expires->lt(today()))
                                    <span class="sc-pill tone-red mt-1"><i class="bi bi-exclamation-triangle"></i> {{ __('Expired') }} · {{ $expires->format('M d, Y') }}</span>
                                    <small class="d-block text-muted">{{ __('Not used for applications. Save your renewed ID.') }}</small>
                                @elseif($expires->lte(today()->addDays(30)))
                                    <span class="sc-pill tone-gold mt-1"><i class="bi bi-clock"></i> {{ __('Expires on') }} {{ $expires->format('M d, Y') }}</span>
                                @else
                                    <small class="d-block text-muted">{{ __('Valid until') }} {{ $expires->format('M d, Y') }}</small>
                                @endif
                            @endif
                        </div>
                        <div class="sc-docs-actions">
                            @if($item['front'] && ($item['front']->file_path ?? null))
                                <a href="{{ \App\Services\SeniorFiles::url($item['front']->file_path) }}" target="_blank" rel="noopener" class="sc-btn outline small">{{ $item['back'] ? __('Front side') : __('View') }}</a>
                            @endif
                            @if($item['back'] && ($item['back']->file_path ?? null))
                                <a href="{{ \App\Services\SeniorFiles::url($item['back']->file_path) }}" target="_blank" rel="noopener" class="sc-btn outline small">{{ __('Back side') }}</a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-folder2', 'title' => __('No documents uploaded yet.'), 'text' => __('Save your IDs and documents here so you do not upload them again when you apply.'), 'actionOpen' => 'addDocumentDialog', 'actionLabel' => __('Add document'), 'actionIcon' => 'bi-plus-lg'])
        @endif
    </section>

    {{-- Saved representatives (kinatawan): picked at payouts and printed on the authorization letter. --}}
    @if(\App\Services\SeniorRepresentatives::ready())
        @php $repErrors = $errors->getBag('representative'); $repFull = $representatives->count() >= \App\Services\SeniorRepresentatives::MAX; @endphp
        <section class="sc-card mt-3" id="my-representatives">
            <div class="sc-card-head d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2><i class="bi bi-person-check"></i> {{ __('My Representatives') }}</h2>
                @if($representatives->isNotEmpty() && !$repFull && !$familySession)
                    <button type="button" class="sc-btn small" data-sc-open="addRepDialog"><i class="bi bi-person-plus"></i> {{ __('Add representative') }}</button>
                @endif
            </div>
            <p class="sc-help">{{ __('The people you trust to claim for you when you cannot come. The office will see them on the payout list and on your authorization letter, so their name is not written again each time.') }}</p>
            @if(session('rep_success'))
                <div class="sc-notice tone-green" role="status"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><div>{{ session('rep_success') }}</div></div>
            @endif
            @if(session('rep_error'))
                <div class="sc-notice" role="alert"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i><div>{{ session('rep_error') }}</div></div>
            @endif
            @if($representatives->isNotEmpty())
                <ul class="sc-list">
                    @foreach($representatives as $rep)
                        <li>
                            <span class="sc-list-icon"><i class="bi bi-person-fill" aria-hidden="true"></i></span>
                            <div class="sc-list-body">
                                <strong>{{ $rep->full_name }}</strong>
                                <span>{{ __($rep->relation) }}@if($loop->first && $representatives->count() > 1) · {{ __('main representative') }}@endif</span>
                                @if($rep->phone || $rep->address)<small>{{ collect([$rep->phone, $rep->address])->filter()->implode(' · ') }}</small>@endif
                                @if($rep->added_by_type === 'staff')<small>{{ __('Added by the office') }}</small>@endif
                            </div>
                            @unless($familySession)<button type="button" class="sc-btn outline small" data-rep-remove="{{ route('senior.representatives.remove', $rep->id) }}" data-rep-name="{{ $rep->full_name }}"><i class="bi bi-trash"></i> {{ __('Remove') }}</button>@endunless
                        </li>
                    @endforeach
                </ul>
                @if($repFull)<p class="sc-help mb-0">{{ __('You can save up to :count representatives.', ['count' => \App\Services\SeniorRepresentatives::MAX]) }}</p>@endif
            @elseif($familySession)
                @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-person-plus', 'title' => __('No representative saved yet.'), 'text' => __('Only the senior can add representatives.')])
            @else
                @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-person-plus', 'title' => __('No representative saved yet.'), 'text' => __('Add a family member or caregiver who can claim for you.'), 'actionOpen' => 'addRepDialog', 'actionLabel' => __('Add representative'), 'actionIcon' => 'bi-person-plus'])
            @endif
        </section>

        <dialog class="sc-dialog" id="addRepDialog" aria-labelledby="addRepTitle" @if($repErrors->any()) data-open-on-load @endif>
            <form method="POST" action="{{ route('senior.representatives.store') }}" class="sc-dialog-box">
                @csrf
                <div class="sc-dialog-head">
                    <h2 id="addRepTitle"><i class="bi bi-person-plus text-success me-1"></i>{{ __('Add representative') }}</h2>
                    <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="sc-dialog-body">
                    @if($repErrors->any())
                        <div class="sc-notice tone-red" role="alert"><i class="bi bi-x-circle-fill" aria-hidden="true"></i><div>{{ $repErrors->first() }}</div></div>
                    @endif
                    <div class="row g-2">
                        <div class="col-12">
                            <label class="sc-label" for="repName">{{ __('Full name') }}</label>
                            <input type="text" id="repName" name="full_name" value="{{ old('full_name') }}" class="form-control" maxlength="150" required autocomplete="off">
                        </div>
                        <div class="col-sm-6">
                            <label class="sc-label" for="repRelation">{{ __('What is this person to you?') }}</label>
                            <select id="repRelation" name="relation" class="form-select" required>
                                <option value="">{{ __('Choose') }}</option>
                                @foreach(\App\Services\SeniorRepresentatives::relations() as $relation)
                                    <option value="{{ $relation }}" @selected(old('relation') === $relation)>{{ __($relation) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="sc-label" for="repPhone">{{ __('Contact number') }} <span class="sc-help">({{ __('optional') }})</span></label>
                            <input type="tel" id="repPhone" name="phone" value="{{ old('phone') }}" class="form-control" maxlength="20" inputmode="tel">
                        </div>
                        <div class="col-12">
                            <label class="sc-label" for="repAddress">{{ __('Address') }} <span class="sc-help">({{ __('optional') }})</span></label>
                            <input type="text" id="repAddress" name="address" value="{{ old('address') }}" class="form-control" maxlength="255">
                        </div>
                    </div>
                    <p class="sc-help mt-2 mb-0">{{ __('Your representative still brings a valid ID and your authorization letter when claiming.') }}</p>
                </div>
                <div class="sc-dialog-foot">
                    <button type="button" class="sc-btn outline small" data-sc-dismiss>{{ __('Cancel') }}</button>
                    <button type="submit" class="sc-btn small"><i class="bi bi-check2"></i> {{ __('Save') }}</button>
                </div>
            </form>
        </dialog>

        <dialog class="sc-dialog" id="removeRepDialog" aria-labelledby="removeRepTitle">
            <form method="POST" action="" class="sc-dialog-box" id="removeRepForm">
                @csrf
                <div class="sc-dialog-head">
                    <h2 id="removeRepTitle"><i class="bi bi-trash text-danger me-1"></i>{{ __('Remove representative?') }}</h2>
                    <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="sc-dialog-body"><p class="mb-0" id="removeRepText"></p></div>
                <div class="sc-dialog-foot">
                    <button type="button" class="sc-btn outline small" data-sc-dismiss>{{ __('Cancel') }}</button>
                    <button type="submit" class="sc-btn small"><i class="bi bi-trash"></i> {{ __('Remove') }}</button>
                </div>
            </form>
        </dialog>
        <script>
            (() => {
                const dialog = document.getElementById('removeRepDialog');
                const form = document.getElementById('removeRepForm');
                const text = document.getElementById('removeRepText');
                const template = @json(__(':name will no longer be listed as your representative.'));
                document.querySelectorAll('[data-rep-remove]').forEach((btn) => btn.addEventListener('click', () => {
                    form.action = btn.dataset.repRemove;
                    text.textContent = template.replace(':name', btn.dataset.repName);
                    dialog.showModal();
                }));
                const add = document.getElementById('addRepDialog');
                if (add && add.hasAttribute('data-open-on-load')) add.showModal();
            })();
        </script>
    @endif

    @php $dateFormErrors = old('_form') === 'osca_date' ? collect($errors->get('osca_id_issued_on')) : collect();
        $documentErrors = old('_form') === 'osca_date' ? collect() : collect($errors->getMessages())->only(['doc_kind', 'id_type', 'id_number', 'document', 'document_back', 'osca_id_issued_on'])->flatten();
        $oscaIssued = \App\Services\SeniorDigitalId::issuedOn($senior);
        $oscaDateMissing = filled($senior->osca_id_no ?? null) && $oscaIssued === null; @endphp
    <dialog class="sc-dialog" id="addDocumentDialog" aria-labelledby="addDocumentTitle">
        <form method="POST" action="{{ route('senior.documents.upload') }}" enctype="multipart/form-data" class="sc-dialog-box" data-doc-form
              data-person-first="{{ $senior->first_name }}" data-person-last="{{ $senior->last_name }}" data-person-birthdate="{{ substr((string) $senior->birthdate, 0, 10) }}">
            @csrf
            <div class="sc-dialog-head">
                <h2 id="addDocumentTitle"><i class="bi bi-folder-plus text-success me-1"></i>{{ __('Add document') }}</h2>
                <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="sc-dialog-body">
                @if($documentErrors->isNotEmpty())
                    <div class="sc-notice tone-red" role="alert"><i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                        <div><ul class="mb-0 ps-3">@foreach($documentErrors as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    </div>
                @endif
                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label class="sc-label" for="docKind">{{ __('What document is this?') }}</label>
                        <select id="docKind" name="doc_kind" class="form-select" required>
                            <option value="">{{ __('Choose') }}</option>
                            @foreach($documentTypes as $kind => $type)
                                <option value="{{ $kind }}" data-photo="{{ $type['photo'] ? '1' : '0' }}" @selected(old('doc_kind') === $kind)>{{ __($type['label']) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6" id="idTypeWrap" @if(old('doc_kind') !== 'Valid ID') hidden @endif>
                        <label class="sc-label" for="idType">{{ __('Kind of ID') }}</label>
                        <select id="idType" name="id_type" class="form-select" data-doc-form-id-type>
                            <option value="">{{ __('Choose') }}</option>
                            @foreach(\App\Services\RequirementDocuments::idGroups() as $groupLabel => $groupTypes)
                                <optgroup label="{{ __($groupLabel) }}">
                                    @foreach($groupTypes as $idType)
                                        <option value="{{ $idType }}" data-one-sided="{{ in_array($idType, \App\Services\RequirementDocuments::ONE_SIDED_IDS, true) ? '1' : '0' }}" @selected(old('id_type') === $idType)>{{ $idType }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <small class="sc-help d-block mt-1">{{ __('One primary ID is enough. With no primary ID, save two secondary IDs.') }}</small>
                    </div>
                </div>

                {{-- The camera and upload buttons appear only after the kind of document (and of ID) is chosen. --}}
                <p class="sc-notice tone-gold mb-0" id="docChooseFirst"><i class="bi bi-hand-index-thumb" aria-hidden="true"></i><span>{{ __('Choose first what document this is. Then you can take a photo or upload the file.') }}</span></p>
                <p class="sc-help fw-semibold mb-2" id="docSides" hidden></p>
                <div class="sc-doc-group" id="docPickArea" hidden>
                    <div class="sc-doc-slot" data-doc-slot data-doc-required="1" data-doc-index="0" data-doc-label="{{ __('Document') }}" data-doc-match="0" data-doc-photo="0" id="docFront">
                        <div class="sc-doc-head"><label for="docFile" data-front-label>{{ __('Document') }}</label><span class="sc-doc-tag is-required">{{ __('Required') }}</span></div>
                        <div class="sc-doc-pick" data-doc-pick>
                            <button type="button" class="sc-btn small" data-doc-camera-btn><i class="bi bi-camera"></i> {{ __('Take a photo') }}</button>
                            <input type="file" accept="image/*" capture="environment" class="visually-hidden" tabindex="-1" aria-hidden="true" data-doc-camera>
                            <label class="sc-btn outline small" for="docFile"><i class="bi bi-upload"></i> {{ __('Upload file') }}</label>
                            <input type="file" id="docFile" name="document" accept=".pdf,.jpg,.jpeg,.png,image/*" class="visually-hidden" data-doc-input>
                            <input type="hidden" name="document_quality" value="" data-doc-quality>
                        </div>
                        <div class="sc-doc-status is-idle" data-doc-status role="status" aria-live="polite"></div>
                        <img alt="" class="sc-doc-preview" data-doc-preview hidden>
                        {{-- A valid ID's number, read from the picture; the senior corrects it if wrong. One ID number, one account. --}}
                        <div class="mt-2" data-id-number-wrap @if(old('doc_kind') !== 'Valid ID') hidden @endif>
                            <label class="sc-label" for="idNumber">{{ __('ID number') }}</label>
                            <input type="text" id="idNumber" name="id_number" value="{{ old('id_number') }}" class="form-control" maxlength="40" autocomplete="off"
                                   placeholder="{{ __('ID number (read from the ID; correct it if wrong)') }}" data-doc-id-number>
                        </div>
                        <input type="hidden" name="id_expiry" value="" data-doc-id-expiry>
                    </div>
                    <div class="sc-doc-slot is-back" data-doc-slot data-doc-side="back" data-doc-required="0" data-doc-back-required="1" data-doc-back-of="0" data-doc-label="{{ __('Back of the card') }}" id="docBack" hidden>
                        <div class="sc-doc-head"><label for="docFileBack">{{ __('Back of the card') }}</label><span class="sc-doc-tag is-required">{{ __('Required') }}</span></div>
                        <div class="sc-doc-pick" data-doc-pick>
                            <button type="button" class="sc-btn small" data-doc-camera-btn><i class="bi bi-camera"></i> {{ __('Take a photo') }}</button>
                            <input type="file" accept="image/*" capture="environment" class="visually-hidden" tabindex="-1" aria-hidden="true" data-doc-camera>
                            <label class="sc-btn outline small" for="docFileBack"><i class="bi bi-upload"></i> {{ __('Upload file') }}</label>
                            <input type="file" id="docFileBack" name="document_back" accept=".pdf,.jpg,.jpeg,.png,image/*" class="visually-hidden" data-doc-input>
                        </div>
                        <div class="sc-doc-status is-idle" data-doc-status role="status" aria-live="polite"></div>
                        <img alt="" class="sc-doc-preview" data-doc-preview hidden>
                    </div>
                </div>
                {{-- The OSCA ID copy: its Date Issued goes on the digital ID. --}}
                <div class="mt-2" id="oscaIssuedWrap" @if(!\App\Http\Controllers\SeniorPortalController::isOscaIdCard((string) old('doc_kind'), old('id_type'))) hidden @endif>
                    @if($oscaIssued)
                        <p class="sc-help mb-0"><i class="bi bi-calendar-check"></i> {{ __('Date Issued on your ID') }}: <strong>{{ \Carbon\Carbon::parse($oscaIssued)->format('F d, Y') }}</strong>. {{ __('If this is wrong, tell your Barangay or the OSCA Office.') }}</p>
                    @else
                        <label class="sc-label" for="oscaIssuedOn">{{ __('Date Issued (written on your OSCA ID)') }}</label>
                        <input type="date" id="oscaIssuedOn" name="osca_id_issued_on" value="{{ old('osca_id_issued_on') }}" class="form-control" max="{{ today()->toDateString() }}" data-osca-issued>
                        <small class="sc-help d-block mt-1 fw-semibold text-success" data-osca-issued-read data-text="{{ __('Read from your ID: :date. Check that it is correct.') }}" hidden></small>
                        <small class="sc-help d-block mt-1">{{ __('This date will appear on your digital ID.') }}</small>
                    @endif
                </div>
                <p class="sc-help mt-2 mb-0" id="docCheckNote" hidden>{{ __('IDs are checked against your name and birthday. This does not replace the office check of the original.') }}</p>
            </div>
            <div class="sc-dialog-foot">
                <button type="button" class="sc-btn outline small" data-sc-dismiss>{{ __('Cancel') }}</button>
                <button type="submit" class="sc-btn small"><i class="bi bi-folder-plus"></i> {{ __('Save to my documents') }}</button>
            </div>
        </form>
    </dialog>

    @if($oscaDateAsk)
        <dialog class="sc-dialog" id="oscaDateDialog" aria-labelledby="oscaDateTitle">
            <form method="POST" action="{{ route('senior.osca_id_date') }}" class="sc-dialog-box">
                @csrf
                <input type="hidden" name="_form" value="osca_date">
                <div class="sc-dialog-head">
                    <h2 id="oscaDateTitle"><i class="bi bi-calendar-plus text-success me-1"></i>{{ __('Date Issued of your OSCA ID') }}</h2>
                    <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="sc-dialog-body">
                    @if($dateFormErrors->isNotEmpty())
                        <div class="sc-notice tone-red" role="alert"><i class="bi bi-x-circle-fill" aria-hidden="true"></i><div>{{ $dateFormErrors->first() }}</div></div>
                    @endif
                    <label class="sc-label" for="oscaDateOnly">{{ __('Date Issued (written on your OSCA ID)') }}</label>
                    <input type="date" id="oscaDateOnly" name="osca_id_issued_on" value="{{ old('osca_id_issued_on') }}" class="form-control" max="{{ today()->toDateString() }}" required
                           @if($oscaCopy) data-osca-copy="{{ \App\Services\SeniorFiles::url($oscaCopy->file_path) }}" @endif>
                    <small class="sc-help d-block mt-1 fw-semibold" data-osca-copy-status hidden></small>
                    <small class="sc-help d-block mt-1">{{ __('OSCA or your Barangay will compare it with the copy you saved.') }}</small>
                </div>
                <div class="sc-dialog-foot">
                    <button type="button" class="sc-btn outline small" data-sc-dismiss>{{ __('Cancel') }}</button>
                    <button type="submit" class="sc-btn small"><i class="bi bi-check2"></i> {{ __('Save') }}</button>
                </div>
            </form>
        </dialog>
    @endif

    @include('partials.message_popup')
    <script src="/assets/js/osca-identity-check.js?v={{ @filemtime(public_path('assets/js/osca-identity-check.js')) ?: 1 }}"></script>
    <script src="/assets/js/osca-document-check.js?v={{ @filemtime(public_path('assets/js/osca-document-check.js')) ?: 1 }}"></script>
    <script>
    (function () {
        const kind = document.getElementById('docKind');
        const idWrap = document.getElementById('idTypeWrap');
        const idType = document.getElementById('idType');
        const front = document.getElementById('docFront');
        const back = document.getElementById('docBack');
        const frontLabel = front.querySelector('[data-front-label]');
        const matched = @json(\App\Services\RequirementDocuments::MATCHED_KINDS);
        const docText = @json(__('Document'));
        const frontText = @json(__('front'));

        // The type decides: compare with the record (IDs, certificates), picture only (photos), and a back (cards).
        function update() {
            const option = kind.options[kind.selectedIndex];
            const isId = kind.value === 'Valid ID';
            idWrap.hidden = !isId;
            front.querySelector('[data-id-number-wrap]').hidden = !isId;
            idType.required = isId;
            const oneSided = isId && idType.options[idType.selectedIndex]?.dataset.oneSided === '1';
            const card = kind.value === 'OSCA ID' || (isId && !oneSided);
            const issuedWrap = document.getElementById('oscaIssuedWrap');
            const oscaCard = kind.value === 'OSCA ID' || (isId && idType.value === @json(\App\Http\Controllers\SeniorPortalController::OSCA_ID_CARD_TYPE));
            issuedWrap.hidden = !oscaCard;
            const issued = issuedWrap.querySelector('[data-osca-issued]');
            if (issued) issued.required = oscaCard;
            back.hidden = !card;
            front.dataset.docPhoto = option && option.dataset.photo === '1' ? '1' : '0';
            front.dataset.docMatch = matched.includes(kind.value) ? '1' : '0';
            // The label names the actual ID ("Marriage Certificate", "UMID"), not just "Valid ID".
            const idName = isId && idType.value ? idType.options[idType.selectedIndex].text : '';
            const name = idName || (option && option.value ? option.text : docText);
            front.dataset.docLabel = name;
            frontLabel.textContent = card ? name + ' (' + frontText + ')' : name;
            back.dataset.docCardName = front.dataset.docCardName = name;
            back.querySelector('label').textContent = back.dataset.docLabel = @json(__('Back of')) + ' ' + name;
            // Papers (certificates, clearances) are photographed standing up; cards lying down.
            front.dataset.docShape = card || idName === 'Passport' ? 'card' : 'page';
            const sides = document.getElementById('docSides');
            sides.hidden = !(kind.value !== '' && (!isId || idType.value !== ''));
            sides.innerHTML = '';
            const icon = document.createElement('i');
            icon.className = 'bi ' + (card ? 'bi-credit-card-2-front' : 'bi-file-earmark-text');
            sides.append(icon, ' ', card ? @json(__('ID card: take a photo of the FRONT, then the BACK.'))
                : (idName === 'Passport' ? @json(__('Passport: one photo of the page with your picture.')) : @json(__('Paper document: one photo of the whole page.'))));
            // Nothing to photograph until it is known what it is (for an ID: which ID).
            const ready = kind.value !== '' && (!isId || idType.value !== '');
            document.getElementById('docPickArea').hidden = !ready;
            document.getElementById('docCheckNote').hidden = !ready;
            const hint = document.getElementById('docChooseFirst');
            hint.hidden = ready;
            hint.querySelector('span').textContent = isId && !ready ? @json(__('Choose the kind of ID first. Then you can take a photo or upload it.')) : @json(__('Choose first what document this is. Then you can take a photo or upload the file.'));
        }
        kind.addEventListener('change', () => {
            update();
            // A photo already chosen is checked again for the new type.
            front.dispatchEvent(new Event('doc:recheck'));
        });
        idType.addEventListener('change', update);
        update();
        // The date on the OSCA ID already saved is read once, when its pop-up is first opened.
        (function () {
            const field = document.querySelector('[data-osca-copy]');
            const dialog = document.getElementById('oscaDateDialog');
            if (!field || !dialog) return;
            const status = dialog.querySelector('[data-osca-copy-status]');
            const show = (text, ok) => { status.hidden = false; status.textContent = text; status.classList.toggle('text-success', !!ok); };
            let started = false;
            async function read() {
                if (started || field.value || !window.OscaDocumentCheck || !window.OscaDocumentCheck.readText || !window.OscaIdentity) return;
                started = true;
                show(@json(__('Reading the Date Issued on your OSCA ID...')));
                try {
                    const blob = await (await fetch(field.dataset.oscaCopy, { credentials: 'same-origin' })).blob();
                    const found = window.OscaIdentity.issuedOnId((await window.OscaDocumentCheck.readText(blob)).text);
                    if (found && !field.value) {
                        field.value = found.iso;
                        show(@json(__('Read from your ID: :date. Check that it is correct.')).replace(':date', found.label), true);
                    } else {
                        show(@json(__('The date could not be read. Type it as written on your OSCA ID.')));
                    }
                } catch (e) {
                    show(@json(__('The date could not be read. Type it as written on your OSCA ID.')));
                }
            }
            new MutationObserver(() => { if (dialog.open) read(); }).observe(dialog, { attributes: true, attributeFilter: ['open'] });
            if (dialog.open) read();
        })();
        @if($dateFormErrors->isNotEmpty() || ($oscaDateAsk && request('add') === 'osca_date'))
            document.getElementById('oscaDateDialog').showModal();
        @elseif($documentErrors->isNotEmpty())
            document.getElementById('addDocumentDialog').showModal();
        @elseif(request('add') === 'osca_id')
            // From the digital ID: "I-upload ang kopya ng iyong OSCA ID".
            kind.value = 'OSCA ID';
            update();
            document.getElementById('addDocumentDialog').showModal();
        @endif
    })();
    </script>

    <p class="text-muted mb-0"><i class="bi bi-shield-check me-1"></i>{{ __('Keep your information correct and up to date.') }}</p>
@endsection
