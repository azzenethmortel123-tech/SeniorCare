{{-- Senior's health referrals: status, history, files, and an upload form for the check-up summary or prescription. --}}
@php
    $myReferrals = \App\Services\HealthReferrals::forSenior((int) $senior->id);
@endphp
@if($myReferrals->isNotEmpty())
    <section id="healthReferrals" class="mb-4">
        @if(session('success'))<div class="alert alert-success"><i class="bi bi-check-circle me-1"></i> {{ session('success') }}</div>@endif

        @foreach($myReferrals as $referral)
            @php
                $isClosed = in_array($referral->status, \App\Services\HealthReferrals::CLOSED, true);
                $note = \App\Services\HealthReferrals::STATUSES[$referral->status][1] ?? '';
            @endphp
            <div class="sc-card">
                <div class="sc-card-head">
                    <h2><i class="bi bi-clipboard2-pulse-fill"></i> {{ __('Health Referral') }}</h2>
                    <span class="sc-pill {{ $isClosed ? '' : 'tone-gold' }}">{{ \App\Services\HealthReferrals::label($referral->status) }}</span>
                    <p>{{ $note }}.
                        @if(in_array($referral->status, ['referred', 'did_not_go'], true))
                            I-print ang referral letter at dalhin sa {{ $referral->referred_to ?: 'health center' }}, tapos i-upload dito ang check-up summary o reseta.
                        @elseif(!$isClosed)
                            I-upload dito ang bagong check-up summary, reseta o lab result para tuloy-tuloy na masubaybayan ng Barangay at OSCA ang iyong kalusugan.
                        @endif
                    </p>
                </div>

                @include('partials.health_referrals.summary', ['showSenior' => false])
                @unless($isClosed)
                    <a href="{{ route('senior.health_referrals.letter', $referral->id) }}" class="sc-btn mt-3"><i class="bi bi-printer"></i> Tingnan at i-print ang referral letter</a>
                @endunless

                <details class="hr-senior-history mt-3" {{ $loop->first ? 'open' : '' }}>
                    <summary><i class="bi bi-clock-history"></i> History ({{ $referral->updates->count() }})</summary>
                    <div class="pt-3">@include('partials.health_referrals.timeline', ['updates' => $referral->updates])</div>
                </details>

                @unless($isClosed)
                    @error('referral_' . $referral->id)<div class="alert alert-warning mt-3 mb-0">{{ $message }}</div>@enderror
                    <details class="hr-senior-form mt-3" {{ $errors->has('referral_' . $referral->id) ? 'open' : '' }}>
                        <summary><i class="bi bi-cloud-arrow-up-fill"></i> Upload check-up summary / prescription</summary>
                        <form method="POST" action="{{ route('senior.health_referrals.update', $referral->id) }}" enctype="multipart/form-data" class="d-grid gap-3 pt-3">
                            @csrf
                            <div>
                                <label class="form-label fw-semibold" for="hrDate{{ $referral->id }}">Check-up date <span class="text-muted fw-normal">(kung kailan nagpa-check-up)</span></label>
                                <input id="hrDate{{ $referral->id }}" type="date" name="checkup_date" max="{{ now()->toDateString() }}" class="form-control">
                            </div>
                            <div>
                                <label class="form-label fw-semibold" for="hrRemarks{{ $referral->id }}">Remarks <span class="text-muted fw-normal">(ano ang sinabi ng doktor, anong gamot ang ibinigay)</span></label>
                                <textarea id="hrRemarks{{ $referral->id }}" name="remarks" rows="3" maxlength="2000" class="form-control"></textarea>
                            </div>
                            @include('partials.health_referrals.file_rows', ['tl' => true])
                            <button type="submit" class="sc-btn"><i class="bi bi-send"></i> Send update</button>
                        </form>
                    </details>
                @endunless
            </div>
        @endforeach
    </section>

    @once
    <style>
        .hr-senior-history > summary, .hr-senior-form > summary { display: flex; gap: 8px; align-items: center; padding: 12px 14px; border: 1px solid #cfe0d1; border-radius: 10px; background: var(--os-forest-soft, #f4faf5); color: var(--os-forest-2, #1e4d23); font-weight: 700; cursor: pointer; list-style: none; }
        .hr-senior-history > summary::-webkit-details-marker, .hr-senior-form > summary::-webkit-details-marker { display: none; }
        .hr-senior-form > summary { border-color: #e3c766; background: #fff8e1; color: #6b5200; }
        .hr-senior-history[open] > summary, .hr-senior-form[open] > summary { border-bottom-left-radius: 0; border-bottom-right-radius: 0; }
    </style>
    @endonce
@endif
