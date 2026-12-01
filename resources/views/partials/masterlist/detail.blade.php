{{--
    One masterlist submission: details, LGU acknowledgment, and the records it contained.
    Params: $submission, $downloadRoute, optional $backRoute
--}}
@php
    $rows = collect($submission->senior_snapshot ?? []);
    $tone = match ($submission->status) {
        'acknowledged' => 'bg-success-subtle text-success-emphasis',
        'returned' => 'bg-danger-subtle text-danger-emphasis',
        default => 'bg-primary-subtle text-primary-emphasis',
    };
    $scope = ($submission->filters['scope'] ?? 'approved') === 'all' ? 'All active seniors' : 'Approved seniors only';
@endphp

<section class="osca-panel mb-3">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-file-earmark-spreadsheet-fill"></i></span>
            <div>
                <h2>{{ $submission->title }}</h2>
                <p>{{ $submission->reference_no }} · Naipasa noong {{ $submission->submitted_at->format('F d, Y \a\t g:i A') }}</p>
            </div>
        </div>
        <div class="osca-panel-actions">
            <span class="badge {{ $tone }} fs-6">{{ $submission->statusLabel() }}</span>
            @isset($backRoute)
                <a href="{{ route($backRoute) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> History</a>
            @endisset
            <a href="{{ route($downloadRoute, $submission->id) }}" class="btn btn-success btn-sm"><i class="bi bi-download"></i> Download CSV</a>
        </div>
    </div>
    <div class="osca-panel-body">
        <dl class="osca-reg-grid cols-3 p-0">
            <div><dt>Submission ID</dt><dd>{{ $submission->reference_no }}</dd></div>
            <div><dt>Date and time</dt><dd>{{ $submission->submitted_at->format('M d, Y · g:i A') }}</dd></div>
            <div><dt>Submitted by (Encoder)</dt><dd>{{ $submission->submitted_by_name }}</dd></div>
            <div><dt>Senior records</dt><dd>{{ number_format($submission->senior_count) }}</dd></div>
            <div><dt>Scope</dt><dd>{{ $scope }}{{ ! empty($submission->filters['barangay']) ? ' · Brgy. ' . $submission->filters['barangay'] : ' · All barangays' }}</dd></div>
            <div><dt>Status</dt><dd>{{ $submission->statusLabel() }}</dd></div>
            @isset($submission->filters['data_check'])
                @php($check = $submission->filters['data_check'])
                <div>
                    <dt>Data check before submitting</dt>
                    <dd>
                        @if(($check['errors'] ?? 0) + ($check['warnings'] ?? 0) === 0)
                            <span class="text-success fw-semibold"><i class="bi bi-patch-check-fill"></i> Clean</span>
                        @else
                            <span class="{{ ($check['errors'] ?? 0) > 0 ? 'text-danger' : 'text-warning-emphasis' }} fw-semibold">{{ $check['errors'] ?? 0 }} error(s) · {{ $check['warnings'] ?? 0 }} warning(s)</span>
                        @endif
                    </dd>
                </div>
            @endisset
            @if($submission->encoder_remarks)
                <div class="span-all"><dt>Encoder notes</dt><dd>{{ $submission->encoder_remarks }}</dd></div>
            @endif
        </dl>

        <div class="ml-ack mt-3 {{ $submission->reviewed_at ? '' : 'is-pending' }}">
            <i class="bi {{ $submission->reviewed_at ? 'bi-chat-left-quote-fill' : 'bi-hourglass-split' }}"></i>
            <div>
                @if($submission->reviewed_at)
                    <strong>{{ $submission->status === 'returned' ? 'Returned by the LGU' : 'Acknowledged by the LGU' }}</strong>
                    · {{ $submission->reviewed_by_name }} · {{ $submission->reviewed_at->format('M d, Y g:i A') }}
                    <div>{{ $submission->lgu_remarks ?: 'No remarks.' }}</div>
                @else
                    <strong>Waiting for the LGU to acknowledge.</strong>
                @endif
            </div>
        </div>
    </div>
</section>

<section class="osca-panel">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-people-fill"></i></span>
            <div><h2>Records in this submission</h2><p>A copy of the masterlist on the day it was submitted. It does not change when records are updated.</p></div>
        </div>
        <div class="osca-panel-actions">
            <input type="search" class="form-control form-control-sm" placeholder="Search the list..." aria-label="Search records" data-ml-filter style="min-width:220px;">
        </div>
    </div>
    <div class="osca-panel-body">
        <div class="table-responsive" style="max-height:560px;">
            <table class="table align-middle mb-0" data-ml-table>
                <thead class="sticky-top">
                    <tr>
                        <th>No.</th><th>OSCA ID</th><th>Pangalan</th><th>Birthdate</th><th>Edad</th><th>Sex</th><th>Barangay</th><th>Sitio</th><th>PWD</th><th>Soc. Pension</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td class="text-muted">{{ $row['no'] ?? $loop->iteration }}</td>
                            <td class="fw-semibold">{{ $row['osca_id'] ?: '—' }}</td>
                            <td class="fw-semibold">{{ $row['last_name'] }}, {{ $row['first_name'] }} {{ $row['middle_name'] }}</td>
                            <td>{{ $row['birthdate'] ?: '—' }}</td>
                            <td>{{ $row['age'] ?? '—' }}</td>
                            <td>{{ $row['sex'] ?: '—' }}</td>
                            <td>{{ $row['barangay'] ?: '—' }}</td>
                            <td>{{ $row['sitio'] ?: '—' }}</td>
                            <td>{{ $row['pwd'] ?: '—' }}</td>
                            <td>{{ $row['social_pension'] ?: '—' }}</td>
                            <td>{{ $row['status'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center">No records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

@once
    <style>
        .ml-ack { display: flex; gap: 12px; align-items: flex-start; padding: 12px 14px; border: 1px solid #cfe3d3; border-radius: 10px; background: var(--osca-green-tint, #f3f8f3); color: #1f3d24; font-size: .9rem; }
        .ml-ack > i { color: var(--osca-green, #1e4d23); font-size: 1.2rem; }
        .ml-ack.is-pending { border-color: #f5d9a8; background: #fffbf3; color: #7c4a03; }
        .ml-ack.is-pending > i { color: var(--osca-gold, #d97706); }
    </style>
    <script>
        document.querySelectorAll('[data-ml-filter]').forEach((input) => {
            const rows = document.querySelectorAll('[data-ml-table] tbody tr');
            input.addEventListener('input', () => {
                const term = input.value.trim().toLowerCase();
                rows.forEach((row) => { row.hidden = term !== '' && !row.textContent.toLowerCase().includes(term); });
            });
        });
    </script>
@endonce
