<details class="mt-2">
    <summary class="small fw-semibold">View consolidated outcome report</summary>
    <div class="border p-2 mt-2 bg-white text-start">
        <a href="{{ route('admin.head.pension_no_show_schedules.print_report', $scheduleId) }}" class="btn btn-sm btn-outline-secondary mb-2">Print / download PDF</a>
        <div class="fw-bold">{{ $snapshot['release_title'] }}</div>
        <small class="text-muted d-block">
            Original release: {{ \Carbon\Carbon::parse($snapshot['release_date'])->format('M d, Y') }} ·
            Follow-up: {{ \Carbon\Carbon::parse($snapshot['scheduled_date'])->format('M d, Y') }} ·
            {{ $snapshot['venue'] }}
        </small>
        @foreach($snapshot['barangays'] as $barangay)
            <div class="fw-semibold mt-2">{{ $barangay['name'] }}</div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-1">
                    <thead><tr><th>OSCA ID</th><th>Beneficiary</th><th>Outcome</th><th>Amount</th><th>Representative</th></tr></thead>
                    <tbody>
                        @foreach($barangay['items'] as $item)
                            <tr>
                                <td>{{ $item['osca_id_no'] ?: '—' }}</td>
                                <td>{{ $item['senior_name'] }}</td>
                                <td>{{ $item['outcome'] === 'claimed' ? 'Claimed during follow-up' : 'Still not claimed' }}</td>
                                <td>₱{{ number_format($item['amount'], 2) }}</td>
                                <td>{{ $item['representative_name'] ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
</details>
