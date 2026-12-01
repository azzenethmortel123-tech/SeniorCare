@extends('admin.mswdo.layout')

@section('title', 'Programs & Services')
@section('page_title', 'Programs & Services')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">OSCA Program Catalog</h2>
            <p class="text-muted mb-0">View the current assistance programs, responsible offices, and application requirements.</p>
        </div>
        <span class="badge text-bg-light border">{{ count($programs) }} programs and services</span>
    </div>

    <div class="row g-3">
        @forelse($programs as $program)
            <div class="col-12 col-xl-6">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                            <h3 class="h5 fw-bold mb-0">{{ $program['title'] }}</h3>
                            <i class="bi bi-grid-fill text-success fs-5" aria-hidden="true"></i>
                        </div>
                        <p class="text-secondary mb-3" style="white-space: pre-line;">{{ $program['description'] }}</p>
                        <div class="small mb-3">
                            <span class="fw-semibold">Responsible office:</span> {{ $program['office'] }}
                        </div>
                        <h4 class="small text-uppercase fw-bold text-secondary">Requirements</h4>
                        <ul class="small mb-0 ps-3">
                            @foreach($program['requirements'] as $requirement)
                                <li class="mb-1">{{ $requirement }}</li>
                            @endforeach
                        </ul>
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-info mb-0">There are no programs listed in the current OSCA catalog.</div>
            </div>
        @endforelse
    </div>
@endsection
