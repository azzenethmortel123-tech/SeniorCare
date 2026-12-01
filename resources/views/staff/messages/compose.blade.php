@extends('layouts.staff')

@section('title', 'Compose Message')
@section('page_title', 'Messages')

@section('content')
<div class="page-header">
    <h5>Compose Message</h5>
    <p>Magpadala ng mensahe sa isang senior citizen.</p>
</div>

<div class="content-card p-3" style="max-width:620px;">
    <form method="POST" action="{{ route('staff.messages.compose.store') }}">
        @csrf
        <div class="mb-3">
            <label for="seniorId" class="form-label fw-semibold small">Recipient</label>
            <select id="seniorId" name="senior_id" class="form-select" required>
                <option value="">Piliin ang senior</option>
                @foreach($seniors as $senior)
                    <option value="{{ $senior->id }}" {{ old('senior_id') == $senior->id ? 'selected' : '' }}>
                        {{ $senior->last_name }}, {{ $senior->first_name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label for="messageBody" class="form-label fw-semibold small">Message</label>
            <textarea id="messageBody" name="body" class="form-control" rows="4" maxlength="2000" required placeholder="I-type ang iyong mensahe...">{{ old('body') }}</textarea>
        </div>
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('staff.messages') }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i> Send</button>
        </div>
    </form>
</div>
@endsection
