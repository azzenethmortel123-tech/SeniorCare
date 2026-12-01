@extends('admin.mswdo.layout')

@section('title', 'Announcements')

@section('content')
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="row g-3">
        <div class="col-xl-5">
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-1">Post an announcement</h2>
                    <p class="text-muted small mb-0">Seniors and officers see it right away, like the announcements of the OSCA Head and Encoder.</p>
                </div>
                <div class="card-body">
                    @include('admin.partials.announcement_form', ['action' => route('admin.mswdo.announcements.store'), 'barangays' => $barangays])
                </div>
            </section>
        </div>
        <div class="col-xl-7">
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h6 fw-bold mb-0">Posted by you</h2></div>
                <div class="list-group list-group-flush">
                    @forelse($announcements as $announcement)
                        <div class="list-group-item py-3">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <strong>{{ $announcement->title }}</strong>
                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">{{ $announcement->audience === 'Panglahatan' ? 'Everyone' : $announcement->audience }}</span>
                            </div>
                            <div class="small text-muted">
                                Posted {{ \Carbon\Carbon::parse($announcement->created_at)->format('M d, Y g:i A') }}
                                · For {{ \Carbon\Carbon::parse($announcement->date)->format('M d, Y') }} {{ $announcement->time }}
                                · {{ $announcement->place }}
                            </div>
                            <p class="mb-0 mt-2 small" style="white-space: pre-line;">{{ $announcement->purpose }}</p>
                        </div>
                    @empty
                        <div class="list-group-item text-center text-muted py-4">No announcements posted yet.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
