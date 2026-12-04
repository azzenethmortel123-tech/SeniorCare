@extends('layouts.barangay')
@section('title', 'Health Referral ' . $referral->reference_no)
@section('page_title', 'Health Referral')
@section('page_subtitle', $referral->reference_no)

@section('content')
    <a href="{{ route('barangay.health_referrals.index') }}" class="btn btn-outline-success btn-sm mb-3"><i class="bi bi-arrow-left"></i> Back to Health Referrals</a>

    @if(session('success'))<div class="alert alert-success"><i class="bi bi-check-circle me-1"></i> {{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

    <div class="row g-3">
        <div class="col-lg-7">
            @include('partials.health_referrals.summary')
            <h2 class="h6 fw-bold text-success mt-4 mb-3"><i class="bi bi-clock-history"></i> History</h2>
            @include('partials.health_referrals.timeline')
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm position-sticky" style="top: 16px">
                <div class="card-header bg-white py-3"><h2 class="h6 fw-bold mb-0"><i class="bi bi-plus-circle"></i> Add an update</h2></div>
                <form method="POST" action="{{ route('barangay.health_referrals.update', $referral->id) }}" enctype="multipart/form-data" class="card-body d-grid gap-3">
                    @csrf
                    <div>
                        <label class="form-label small fw-semibold" for="hrStatus">Status</label>
                        <select id="hrStatus" name="status" class="form-select">
                            @foreach(\App\Services\HealthReferrals::STATUSES as $key => [$label, $note])
                                <option value="{{ $key }}" @selected(old('status', $referral->status) === $key)>{{ $label }} — {{ $note }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold" for="hrDate">Check-up date <span class="text-muted fw-normal">(optional)</span></label>
                        <input id="hrDate" type="date" name="checkup_date" value="{{ old('checkup_date') }}" max="{{ now()->toDateString() }}" class="form-control">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold" for="hrRemarks">Health remarks</label>
                        <textarea id="hrRemarks" name="remarks" rows="4" class="form-control" maxlength="2000" placeholder="What happened? Doctor's findings, medicines given, next check-up…">{{ old('remarks') }}</textarea>
                    </div>
                    @include('partials.health_referrals.file_rows')
                    <button type="submit" class="btn btn-success"><i class="bi bi-send"></i> Save update</button>
                    <small class="text-muted">The senior is notified and sees this update in their Health Profile.</small>
                </form>
            </div>
        </div>
    </div>
@endsection
