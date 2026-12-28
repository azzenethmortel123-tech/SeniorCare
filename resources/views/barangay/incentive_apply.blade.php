@extends('layouts.barangay')
@section('title', 'Apply for a Senior')
@section('page_title', 'Apply for a Senior')
@section('page_subtitle', $senior->first_name . ' ' . $senior->last_name . ' · Age ' . \App\Services\SeniorIncentives::ageOf($senior))

@section('content')
    @include('admin.head.incentives._styles')
    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Not sent yet. Choose the files again after correcting these:</strong>
            <ul class="mb-0">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('barangay.incentives.store', [$senior->id, $program]) }}" enctype="multipart/form-data" class="ib-panel ib-apply">
        @csrf
        <h2>{{ $service['title'] }}</h2>
        <p class="ib-deadline">Until {{ \Carbon\Carbon::parse($batch->deadline)->format('M d, Y') }}</p>

        @include('partials.requirement_slots_staff', ['slots' => $slots])

        <label class="ib-consent">
            <input type="checkbox" name="consent" value="1" class="form-check-input" required>
            <span>The senior agreed that the barangay applies for them and the documents are theirs.</span>
        </label>
        <p class="ib-note">PDF, JPG or PNG, up to 10 MB each. The senior will also be notified.</p>
        <div class="ib-foot">
            <a href="{{ route('barangay.incentives') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-success">Send application</button>
        </div>
    </form>
@endsection
