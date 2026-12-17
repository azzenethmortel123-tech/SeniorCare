@extends('layouts.barangay')
@section('title', 'Health Monitoring')
@section('page_title', 'Health Monitoring')
@section('page_subtitle', 'Seniors of ' . $barangayName . ' with an illness that is not being treated')

@section('content')
    @include('partials.health_tabs', ['active' => 'checkups', 'checkupsUrl' => route('barangay.health_flags'), 'referralsUrl' => route('barangay.health_referrals.index'), 'forBarangay' => true])
    <div class="alert alert-light border small mb-3">
        <i class="bi bi-info-circle me-1"></i>
        From the quarterly health check. <strong>Needs action now</strong>: an untreated illness that may be contagious, or that a health professional still has to assess. Please help these seniors get a check-up. The OSCA Head may also send a referral letter; it appears in the Referrals tab.
    </div>

    @php
        $urgentTotal = $all->where('level', \App\Services\SeniorHealthFlags::URGENT)->count();
        $tabs = [
            [null, 'All', $all->count()],
            ['urgent', 'Needs action now', $urgentTotal],
            ['check_up', 'Check-up recommended', $all->count() - $urgentTotal],
        ];
    @endphp
    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach($tabs as [$key, $label, $count])
            <a href="{{ route('barangay.health_flags', array_filter(['level' => $key])) }}"
               class="btn btn-sm {{ $level === $key ? ($key === 'urgent' ? 'btn-danger' : 'btn-success') : 'btn-outline-secondary' }}">
                {{ $label }} <span class="badge bg-light text-dark ms-1">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Senior</th><th>Age</th><th>OSCA ID</th><th>Recommendation</th></tr>
                </thead>
                <tbody>
                    @forelse($flagged as $item)
                        <tr>
                            <td class="fw-semibold">{{ $item->name }}</td>
                            <td>{{ $item->age }}</td>
                            <td>{{ $item->osca_id_no ?: '—' }}</td>
                            <td>
                                <span class="badge {{ $item->level === 'urgent' ? 'bg-danger' : 'bg-success' }}">{{ $item->level === 'urgent' ? 'Needs action now' : 'Check-up' }}</span>
                                <small class="d-block text-muted mt-1">{{ $item->recommendation }}</small>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No senior in this list.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
