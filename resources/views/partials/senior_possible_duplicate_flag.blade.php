{{-- Shows while a registration waits for approval when another record has the same name
     (but not the same birthday). The Barangay checks at the interview. Needs $senior. --}}
@if(!empty($senior->possible_duplicate_of) && ($senior->status ?? null) !== 'Approved')
    @php
        $sameName = \Illuminate\Support\Facades\DB::table('seniors')
            ->where('id', $senior->possible_duplicate_of)
            ->first(['id', 'first_name', 'middle_name', 'last_name', 'birthdate', 'status', 'barangay_id']);
        $sameNameBarangay = $sameName && $sameName->barangay_id && \Illuminate\Support\Facades\Schema::hasTable('barangays')
            ? \Illuminate\Support\Facades\DB::table('barangays')->where('id', $sameName->barangay_id)->value('name')
            : null;
    @endphp
    @if($sameName)
        <div class="alert alert-warning d-flex gap-2 align-items-start mb-3" role="status">
            <i class="bi bi-people-fill mt-1"></i>
            <div>
                <strong class="d-block">Possible duplicate</strong>
                Another record has the same name:
                <strong>{{ $sameName->last_name }}, {{ $sameName->first_name }} {{ $sameName->middle_name }}</strong>
                (record #{{ $sameName->id }}, {{ $sameName->status ?: 'no status' }}{{ $sameNameBarangay ? ', ' . $sameNameBarangay : '' }},
                born {{ $sameName->birthdate ? \Illuminate\Support\Carbon::parse($sameName->birthdate)->format('M j, Y') : 'not recorded' }}).
                At the interview, compare the valid ID and birthday to make sure they are different people.
            </div>
        </div>
    @endif
@endif
