{{-- Progress of a batch per barangay. Needs $progress (IncentiveBatches::progress) and $isOpen. --}}
@if($progress->barangays->isEmpty())
    @include('partials.empty_state', ['icon' => 'bi-people', 'boxed' => true, 'title' => 'No eligible senior or application in this batch.'])
@else
    <table class="table align-middle mb-0 ib-table">
        <thead><tr><th>Barangay</th>@if($isOpen)<th>Progress</th>@endif<th>Applied</th><th>To verify</th><th>Returned</th><th>Verified</th><th>Rejected</th>@if($isOpen)<th>Not yet applied</th>@endif</tr></thead>
        <tbody>
            @foreach($progress->barangays as $name => $row)
                @php $eligible = $row->applied + $row->waiting; @endphp
                <tr>
                    <td data-label="Barangay"><strong>{{ $name }}</strong></td>
                    @if($isOpen)<td data-label="Progress"><div class="ib-bar"><span><i style="width: {{ $eligible ? (int) floor($row->applied / $eligible * 100) : 0 }}%"></i></span> {{ $row->applied }} of {{ $eligible }}</div></td>@endif
                    <td data-label="Applied">{{ $row->applied }}</td>
                    <td data-label="To verify">{{ $row->to_verify }}</td>
                    <td data-label="Returned">{{ $row->returned }}</td>
                    <td data-label="Verified">{{ $row->verified }}</td>
                    <td data-label="Rejected">{{ $row->rejected }}</td>
                    @if($isOpen)<td data-label="Not yet applied">{{ $row->waiting }}</td>@endif
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
