@extends('layouts.staff')

@section('title', 'Allowance Release')

@section('content')
<div class="topbar d-print-none">
    <h3 class="fw-bold mb-0">Allowance Release Management</h3>
</div>

{{-- Page Header --}}
<div class="mb-4">
    <h2 class="fw-bold mb-1">Allowance Release Management</h2>
    <p class="text-muted mb-0">Record and manage the release of senior citizen allowances.</p>
</div>

{{-- Filter Form --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control" placeholder="Name or OSCA ID">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Barangay</label>
                <select name="barangay" class="form-select">
                    <option value="">All Barangays</option>
                    @foreach($barangays as $b)
                        <option value="{{ $b->name }}" {{ request('barangay') == $b->name ? 'selected' : '' }}>
                            {{ $b->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="Claimed" {{ request('status') == 'Claimed' ? 'selected' : '' }}>Claimed</option>
                    <option value="Not Yet Claimed" {{ request('status') == 'Not Yet Claimed' ? 'selected' : '' }}>Not Yet Claimed</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-success w-100">
                    <i class="bi bi-search me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Main Table --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th class="text-center" style="width: 4%;">#</th>
                    <th>OSCA ID</th>
                    <th>Beneficiary</th>
                    <th>Barangay</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Date Released</th>
                    <th>Remarks</th>
                    <th class="text-end" style="width: 18%;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($allowances as $index => $a)
                    <tr>
                        <td class="text-center text-muted">{{ $allowances->firstItem() + $index }}</td>
                        <td class="fw-medium">{{ $a->osca_id_no ?? '—' }}</td>
                        <td>{{ $a->last_name }}, {{ $a->first_name }}</td>
                        <td>{{ $a->barangay }}</td>
                        <td class="text-center">
                            @if($a->status == 'Claimed')
                                <span class="badge bg-success">Claimed</span>
                            @else
                                <span class="badge bg-warning text-dark">Not Yet Claimed</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $a->date_released ?? '—' }}</td>
                        <td class="text-muted small">{{ $a->remarks ?? '—' }}</td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                <button type="button"
                                        class="btn btn-sm btn-success"
                                        data-bs-toggle="modal"
                                        data-bs-target="#releaseModal{{ $a->id }}">
                                    <i class="bi bi-check-circle"></i> Record
                                </button>

                                <a href="{{ route('staff.allowances.print', $a->id) }}"
                                   target="_blank"
                                   class="btn btn-sm btn-outline-secondary"
                                   title="Print">
                                    <i class="bi bi-printer"></i>
                                </a>

                                @if($a->status == 'Claimed')
                                    <form action="{{ route('staff.allowances.unclaim', $a->id) }}"
                                          method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Are you sure you want to undo this claim?')">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Undo Claim">
                                            Undo
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>

                    {{-- Release Modal --}}
                    <div class="modal fade" id="releaseModal{{ $a->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <form class="modal-content" method="POST"
                                  action="{{ route('staff.allowances.release', $a->id) }}"
                                  enctype="multipart/form-data">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title fw-semibold">
                                        Record Release — {{ $a->last_name }}, {{ $a->first_name }}
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Date Released <span class="text-danger">*</span></label>
                                        <input type="date" name="date_released" class="form-control"
                                               value="{{ date('Y-m-d') }}" required>
                                    </div>

                                    <hr class="my-3">

                                    <p class="small fw-semibold text-muted mb-3">
                                        Kung may kumuha na representative (hindi mismong senior):
                                    </p>

                                    <div class="mb-3">
                                        <label class="form-label">Pangalan ng Representative <span class="text-muted">(opsyonal)</span></label>
                                        <input type="text" name="representative_name" class="form-control"
                                               placeholder="Iwanang blangko kung mismong senior ang kumuha">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Patunay / Authorization Letter <span class="text-muted">(opsyonal)</span></label>
                                        <input type="file" name="proof_document" class="form-control"
                                               accept="image/*,application/pdf">
                                        <div class="form-text">Larawan o PDF ng ID/authorization letter. Max 3MB.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Note tungkol sa patunay <span class="text-muted">(opsyonal)</span></label>
                                        <input type="text" name="proof_notes" class="form-control"
                                               placeholder="Hal. Valid ID ng anak, Barangay Certification">
                                    </div>

                                    <hr class="my-3">

                                    <div class="mb-0">
                                        <label class="form-label">Remarks</label>
                                        <textarea name="remarks" class="form-control" rows="2">{{ $a->remarks }}</textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-success">
                                        <i class="bi bi-check-lg me-1"></i> Save Release
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
                            No allowance records found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Pagination --}}
@if($allowances->hasPages())
    <div class="mt-4 d-flex justify-content-center">
        {{ $allowances->links() }}
    </div>
@endif
@endsection
