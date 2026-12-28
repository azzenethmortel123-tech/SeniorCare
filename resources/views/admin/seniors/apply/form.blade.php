{{-- Barangay or Encoder: upload the requirements of one service and send it for the senior. --}}
@extends($layout)

@section('title', 'Apply for a Senior')
@section('page_title', 'Apply for a Senior')
@section('page_subtitle', $senior->last_name . ', ' . $senior->first_name . ' · Age ' . \App\Services\SeniorIncentives::ageOf($senior))

@section('content')
    @include('admin.head.incentives._styles')
    @include('admin.seniors.apply._styles')

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Not sent yet. Choose the files again after correcting these:</strong>
            <ul class="mb-0">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route($routes['store'], [$senior->id, $slug]) }}" enctype="multipart/form-data" class="ib-panel ib-apply">
        @csrf
        <h2>{{ $service['title'] }}</h2>
        <p class="text-muted mb-3">{{ $service['office'] ?? 'OSCA Office' }}@if(!empty($service['location'])) · {{ $service['location'] }}@endif</p>

        @if(empty($service['requirements']))
            <p>This service has no documents to upload.</p>
        @else
            @include('partials.requirement_slots_staff', ['slots' => $slots])
        @endif

        <label class="ib-consent">
            <input type="checkbox" name="consent" value="1" class="form-check-input" required>
            <span>The senior asked {{ $officeLabel }} to apply for them, and the documents are theirs.</span>
        </label>
        <p class="ib-note">
            PDF, JPG or PNG, up to 10 MB each.
            @if($hasAccount)
                The senior will also see it in their account.
            @elseif($phone)
                The senior has no online account. Each update goes by SMS to the number on the record.
            @else
                The senior has no online account and no phone number. Tell them about each update in person.
            @endif
        </p>
        <div class="ib-foot">
            <a href="{{ route($routes['choose'], $senior->id) }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-success">Send application</button>
        </div>
    </form>
@endsection
