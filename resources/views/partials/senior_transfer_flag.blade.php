{{-- Shows on a senior's record when they registered as a transfer, and warns when the OSCA ID they
     brought already belongs to another record (flagged instead of refused). Needs $senior. --}}
@if(($senior->registration_type ?? null) === 'transfer' || !empty($senior->osca_id_duplicate_of))
    @php
        $duplicate = !empty($senior->osca_id_duplicate_of)
            ? \Illuminate\Support\Facades\DB::table('seniors')->where('id', $senior->osca_id_duplicate_of)->first(['id', 'first_name', 'last_name', 'osca_id_no', 'status'])
            : null;
    @endphp
    <div class="alert {{ $duplicate ? 'alert-danger' : 'alert-info' }} d-flex gap-2 align-items-start mb-3" role="status">
        <i class="bi {{ $duplicate ? 'bi-exclamation-octagon-fill' : 'bi-arrow-left-right' }} mt-1"></i>
        <div>
            <strong class="d-block">Transfer from another town</strong>
            From: {{ $senior->transferred_from ?: 'not given' }} · Old OSCA ID: <strong>{{ $senior->transfer_osca_id_no ?: 'none given' }}</strong>
            @if(($senior->registration_type ?? null) === 'transfer' && !$duplicate)
                <div class="mt-1">A new Bansud OSCA ID is issued after approval. Collect the old ID when the new one is released.</div>
            @endif
            @if($duplicate)
                <div class="mt-1">
                    <strong>Possible duplicate OSCA ID.</strong> This ID already belongs to
                    {{ $duplicate->last_name }}, {{ $duplicate->first_name }} (record #{{ $duplicate->id }}, {{ $duplicate->status }}).
                    Check whether they are the same person before approving. The ID was not copied to this record.
                </div>
                @if(session('role') === 'encoder')
                    <form method="POST" action="{{ route('admin.encoder.senior_management.clear_osca_duplicate', $senior->id) }}" class="d-flex flex-wrap gap-2 mt-2" data-confirm="Clear this flag? Do this only after checking that they are different people.">
                        @csrf
                        <input type="text" name="note" class="form-control form-control-sm" style="max-width:340px;" maxlength="500" required placeholder="How you checked (e.g. different birthdate, called LGU)">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Different people: clear flag</button>
                    </form>
                @endif
            @endif
        </div>
    </div>
@endif
