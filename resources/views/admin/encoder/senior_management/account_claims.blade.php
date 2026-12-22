<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senior Account Verification - OSCA SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body{background:var(--os-ivory, #f4f6f9);color:var(--os-text, #0f172a);font-family:Arial,Helvetica,sans-serif;font-size:.92rem}
        .main-workspace{margin-left:260px;min-height:100vh}.workspace-banner{background:#fff;padding:16px 28px;border-bottom:1px solid var(--os-border-strong, #cbd5e1)}
        .dashboard-container{padding:22px 28px}.claim-card{background:#fff;border:1px solid var(--os-border-strong, #cbd5e1);border-radius:6px;padding:18px;margin-bottom:14px}
        .private-data{background:var(--os-ivory-2, #f8fafc);border:1px solid var(--os-beige, #e2e8f0);border-radius:4px;padding:12px}.status-pill{font-size:.75rem;text-transform:uppercase;font-weight:700}
        .filter-panel{background:#fff;border:1px solid #dbe3eb;border-radius:8px;padding:16px;margin-bottom:16px}
        .claims-table td{vertical-align:middle}.claims-table .applicant-name{min-width:180px}.claims-table .review-cell{min-width:130px}
        .claim-details{max-width:560px}.claim-details summary{cursor:pointer;color:#176b3a;font-weight:600}
        @if(session('role') !== 'head_admin')
            @media(max-width:991px){.main-workspace{margin-left:0}.dashboard-container{padding:15px}.workspace-banner{padding:12px 15px}}
            @include('admin.encoder.partials.sidebar-styles')
        @endif
    </style>
</head>
<body>
@if(session('role') === 'head_admin')
    @include('admin.head.partials.sidebar')
@else
    @include('admin.encoder.partials.sidebar')
@endif
<main class="main-workspace">
    <header class="workspace-banner d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3"><button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button"><i class="bi bi-list fs-4"></i></button><div><h1 class="h5 fw-bold mb-0">Senior Account Verification</h1><small class="text-muted">Restricted OSCA review queue</small></div></div>
        <div class="d-flex align-items-center gap-2">
            @if(session('role') === 'encoder')
                <a href="{{ route('admin.encoder.senior_management.bulk.import') }}" class="btn btn-sm btn-outline-success">Reference imports</a>
            @endif
            <div id="headBellWrap">@include('partials.admin_notification_bell')</div>
        </div>
    </header>
    <div class="dashboard-container">
        @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        <div class="alert alert-warning"><strong>View only.</strong> The Barangay of each senior checks and decides these requests; it is notified when one comes in. Identity details are encrypted at rest. Approved, rejected and reviewed requests can be seen with the Status filter.</div>
        <form method="GET" action="{{ route('admin.senior_account_claims.index') }}" class="filter-panel">
            <div class="row g-2 align-items-end">
                <div class="col-lg-5">
                    <label for="claimSearch" class="form-label small fw-semibold">Search requests</label>
                    <input id="claimSearch" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Name, OSCA ID, address, email, or request #">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="claimStatus" class="form-label small fw-semibold">Status</label>
                    <select id="claimStatus" name="status" class="form-select">
                        <option value="">All open statuses</option>
                        @foreach(\App\Services\AccountVerifications::LABELS as $status => $statusLabel)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $statusLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label for="claimBarangay" class="form-label small fw-semibold">Barangay</label>
                    <select id="claimBarangay" name="barangay_id" class="form-select">
                        <option value="">All barangays</option>
                        @foreach($barangays as $barangay)
                            <option value="{{ $barangay->id }}" @selected((string) ($filters['barangay_id'] ?? '') === (string) $barangay->id)>{{ $barangay->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-success flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('admin.senior_account_claims.index') }}" class="btn btn-outline-secondary">Clear</a>
                </div>
            </div>
        </form>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover table-bordered claims-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Request</th><th>Applicant</th><th>OSCA ID</th><th>Barangay</th><th>Status</th><th>Review</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($claims as $claim)
                            @php
                                $barangayName = $barangays->firstWhere('id', $claim->identity['barangay_id'])?->name ?? ('ID ' . ($claim->identity['barangay_id'] ?? '—'));
                            @endphp
                            <tr>
                                <td class="text-nowrap"><strong>#{{ $claim->id }}</strong><div class="small text-muted">{{ $claim->created_at }}</div></td>
                                <td class="applicant-name">
                                    <strong>{{ preg_replace('/\s+/', ' ', trim($claim->identity['first_name'] . ' ' . $claim->identity['middle_name'] . ' ' . $claim->identity['last_name'])) }}</strong>
                                    <div class="small text-muted">DOB: {{ $claim->identity['birthdate'] ?: 'Not provided' }}</div>
                                </td>
                                <td>{{ $claim->identity['osca_id_no'] ?: 'Not provided' }}</td>
                                <td>{{ $barangayName }}</td>
                                <td><span class="status-pill badge text-bg-secondary">{{ \App\Services\AccountVerifications::LABELS[$claim->status] ?? str_replace('_', ' ', $claim->status) }}</span>@if($claim->reviewed_at)<div class="small text-muted">By Barangay, {{ \Carbon\Carbon::parse($claim->reviewed_at)->format('M d, Y') }}</div>@endif</td>
                                <td class="review-cell">
                                    <details class="claim-details">
                                        <summary>Details</summary>
                                        <div class="private-data mt-2">
                                            <div><strong>Address:</strong> {{ $claim->identity['address_line'] ?: 'Not provided' }}</div>
                                            <div><strong>Email:</strong> {{ $claim->identity['email'] ?: 'Not provided' }}</div>
                                            <div><strong>Phone:</strong> {{ $claim->identity['phone'] ?: 'Not provided' }}</div>
                                            @if($claim->matching_method)<div><strong>Match type:</strong> {{ str_replace('_', ' ', $claim->matching_method) }}</div>@endif
                                        </div>
                                        @if($claim->candidates->isNotEmpty())
                                            <h2 class="h6 mt-3">Potential records (verify against official documents)</h2>
                                            <div class="table-responsive"><table class="table table-sm table-bordered"><thead><tr><th>Record</th><th>Name</th><th>Birthdate</th><th>Address</th><th>Record status</th><th>Account</th></tr></thead><tbody>
                                            @foreach($claim->candidates as $candidate)<tr><td>{{ $candidate->id }}</td><td>{{ $candidate->first_name }} {{ $candidate->middle_name }} {{ $candidate->last_name }}</td><td>{{ $candidate->birthdate }}</td><td>{{ $candidate->address_line ?: 'Not recorded' }}</td><td>{{ $candidate->status }}</td><td>{{ $candidate->account_claim_status }}</td></tr>@endforeach
                                            </tbody></table></div>
                                        @endif
                                        @if($claim->review_notes)<p class="mt-3 mb-1"><strong>Previous review notes:</strong> {{ $claim->review_notes }}</p>@endif
                                        <p class="small text-muted mt-2 mb-0"><i class="bi bi-eye me-1"></i>View only. {{ $barangayName }} decides this request.</p>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">No matching account verification requests.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3">
            <small class="text-muted">Showing {{ $claims->firstItem() ?? 0 }}–{{ $claims->lastItem() ?? 0 }} of {{ $claims->total() }} requests</small>
            {{ $claims->links() }}
        </div>
    </div>
</main>
<script>const toggle=document.getElementById('sidebarToggle'), sidebar=document.getElementById('sidebarPanel'); if(toggle&&sidebar)toggle.addEventListener('click',()=>sidebar.classList.toggle('show'));</script>
</body>
</html>
