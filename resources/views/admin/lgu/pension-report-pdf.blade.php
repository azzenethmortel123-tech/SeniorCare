<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Final Pension Release Report</title>
    <style>
        body { color: #111; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h1 { font-size: 16px; margin: 0 0 5px; }
        p { margin: 3px 0; }
        table { border-collapse: collapse; margin-top: 14px; width: 100%; }
        th, td { border: 1px solid #777; padding: 6px; text-align: left; }
        th { background: #eee; }
    </style>
</head>
<body>
    <h1>Final Pension Release Report</h1>
    <p><strong>Release:</strong> {{ $release->title }}</p>
    <p><strong>Release date:</strong> {{ $release->date_released ? \Illuminate\Support\Carbon::parse($release->date_released)->format('F j, Y') : '—' }}</p>
    <p><strong>Total beneficiaries:</strong> {{ $summary['beneficiary_count'] }}</p>
    <p><strong>Claimed during original release:</strong> {{ $summary['claimed_count'] }}</p>
    <p><strong>Original No Show records:</strong> {{ $summary['no_show_count'] }}</p>
    <p><strong>Reviewed by OSCA Head:</strong> {{ \Illuminate\Support\Carbon::parse($finalReportSubmission->reviewed_at)->format('F j, Y g:i A') }}</p>
    <p><strong>Submitted to LGU:</strong> {{ \Illuminate\Support\Carbon::parse($finalReportSubmission->submitted_to_lgu_at)->format('F j, Y g:i A') }}</p>
    @if($finalReportSubmission->submission_reference)<p><strong>Submission reference:</strong> {{ $finalReportSubmission->submission_reference }}</p>@endif
    <p>Original claim and no-show outcomes remain unchanged. Follow-up settlements are shown separately; no-show beneficiaries without a recorded follow-up claim remain unsettled.</p>

    <table>
        <thead>
            <tr><th>No.</th><th>OSCA ID</th><th>Beneficiary</th><th>Current Barangay</th><th>Amount</th><th>Original outcome</th><th>Original claim details</th><th>Follow-up outcome</th><th>Final status</th></tr>
        </thead>
        <tbody>
        @forelse($reportRows as $index => $beneficiary)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $beneficiary->osca_id_no ?: '—' }}</td>
                <td>{{ $beneficiary->last_name }}, {{ $beneficiary->first_name }} {{ $beneficiary->middle_name }}</td>
                <td>{{ $beneficiary->barangay_name ?: 'Unassigned' }}</td>
                <td>PHP {{ number_format((float) $beneficiary->amount, 2) }}</td>
                <td>{{ $beneficiary->original_status }}</td>
                <td>
                    @if($beneficiary->original_status === 'Claimed')
                        {{ $beneficiary->original_claimed_at ? \Illuminate\Support\Carbon::parse($beneficiary->original_claimed_at)->format('M j, Y g:i A') : 'Claim time not recorded' }}
                        · {{ $beneficiary->original_representative_name ?: 'Self' }}
                    @else
                        —
                    @endif
                </td>
                <td>
                    @forelse($beneficiary->follow_up_outcomes as $cycleOutcome)
                        <div>
                            <strong>Cycle {{ $cycleOutcome['cycle_number'] }} · Captured Barangay: {{ $cycleOutcome['barangay_name'] ?: 'Not recorded' }}:</strong>
                            @if($cycleOutcome['outcome'] === 'claimed')
                                Received {{ $cycleOutcome['follow_up_claimed_at'] ? '· ' . \Illuminate\Support\Carbon::parse($cycleOutcome['follow_up_claimed_at'])->format('M j, Y g:i A') : '' }}
                                · {{ $cycleOutcome['representative_name'] ?: 'Self' }}
                            @else
                                Not claimed in follow-up
                            @endif
                        </div>
                    @empty
                        @if($beneficiary->original_status === 'No Show')
                            No recorded follow-up claim
                        @else
                            Not applicable
                        @endif
                    @endforelse
                </td>
                <td>{{ $beneficiary->settlement_status }}</td>
            </tr>
        @empty
            <tr><td colspan="9">There were no beneficiaries recorded for this release.</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
