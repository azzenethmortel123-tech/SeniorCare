@extends('admin.federation.layout')
@section('title', 'Financial Incentives')
@section('page_title', 'Financial Incentives')
@section('page_subtitle', 'Incentive batches and the applicants of each barangay')

@section('content')
    @include('admin.head.incentives._styles')

    @if(!$batch)
        @include('partials.empty_state', ['icon' => 'bi-gift', 'boxed' => true, 'title' => 'No incentive batch yet', 'text' => 'You will be notified when the OSCA Head opens one.'])
    @else
        <section class="ib-card">
            <div class="ib-card-main">
                <h3>{{ \App\Services\SeniorIncentives::program($batch->program)['label'] }}</h3>
                <p>{{ $batch->title }} · {{ \App\Services\IncentiveBatches::bracketText($batch) }}</p>
                <p class="ib-deadline">
                    <span class="ib-state {{ $isOpen ? 'is-open' : '' }}">{{ $isOpen ? 'Open' : 'Closed' }}</span>
                    {{ $isOpen ? 'Until' : \App\Services\IncentiveBatches::stageLabel($batch, \App\Services\IncentiveBatches::stage($batch, $progress->total)) . ' · Since' }} {{ \Carbon\Carbon::parse($isOpen ? $batch->deadline : ($batch->closed_at ?: $batch->deadline))->format('M d, Y') }}
                </p>
            </div>
            <dl class="ib-counts">
                <div><dt>Applied</dt><dd>{{ $progress->total->applied }}</dd></div>
                <div><dt>Verified</dt><dd>{{ $progress->total->verified }}</dd></div>
                <div><dt>{{ \App\Services\SocialPension::is($batch->program) ? 'Approved' : 'Received' }}</dt><dd>{{ $progress->total->claimed }}</dd></div>
                @if($isOpen)<div><dt>Not yet applied</dt><dd>{{ $progress->total->waiting }}</dd></div>@endif
            </dl>
            @if($batches->count() > 1)
                <form method="GET" action="{{ route('admin.federation.incentives') }}">
                    <select name="batch" class="form-select" aria-label="Batch" onchange="this.form.submit()">
                        @foreach($batches as $choice)<option value="{{ $choice->id }}" @selected($choice->id === $batch->id)>{{ $choice->title }}</option>@endforeach
                    </select>
                </form>
            @endif
        </section>

        <section class="ib-panel">
            <h2>By barangay</h2>
            @include('admin.head.incentives._barangay_table')
            <p class="ib-note">View only. The barangay helps its seniors apply and the Encoder checks the requirements.</p>
        </section>
    @endif
@endsection
