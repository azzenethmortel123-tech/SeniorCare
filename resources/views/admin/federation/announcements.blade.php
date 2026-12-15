@extends('admin.federation.layout')

@section('title', 'Announcements')
@section('page_title', 'Announcements')

@section('content')
    <div class="mb-3">
        <h2 class="h4 fw-bold mb-1">Published Announcements</h2>
        <p class="text-muted mb-0">View current OSCA announcements. This page is read-only.</p>
    </div>
    <div class="row g-3">
        @forelse($announcements as $announcement)
            <div class="col-12 col-xl-6">
                <article class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                            <h3 class="h5 fw-bold mb-0">{{ $announcement->title }}</h3>
                            @if($announcement->category)
                                <span class="badge text-bg-info">{{ $announcement->category }}</span>
                            @endif
                        </div>
                        @if($announcement->purpose)
                            <p class="mb-2">{{ $announcement->purpose }}</p>
                        @endif
                        @if(filled(data_get($announcement, 'description')))
                            <p class="text-muted mb-3">{{ data_get($announcement, 'description') }}</p>
                        @endif
                        <div class="small text-muted d-flex flex-wrap gap-3">
                            @if($announcement->date)<span><i class="bi bi-calendar3 me-1"></i>{{ \Illuminate\Support\Carbon::parse($announcement->date)->format('M d, Y') }}</span>@endif
                            @if($announcement->time)<span><i class="bi bi-clock me-1"></i>{{ \Illuminate\Support\Carbon::parse($announcement->time)->format('g:i A') }}</span>@endif
                            @if($announcement->place)<span><i class="bi bi-geo-alt me-1"></i>{{ $announcement->place }}</span>@endif
                        </div>
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12"><div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">There are no published announcements right now.</div></div></div>
        @endforelse
    </div>
    @if($announcements->hasPages())<div class="mt-3">{{ $announcements->links() }}</div>@endif
@endsection
