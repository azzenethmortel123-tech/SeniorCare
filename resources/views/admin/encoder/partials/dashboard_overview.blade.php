{{-- Encoder dashboard (SeniorCare design). Needs $enc from App\Services\EncoderDashboardData::build(). --}}
@include('partials.dash_styles')

<div class="dh-action-grid">
    <a href="{{ route('admin.encoder.senior_management.register') }}" class="dh-action is-dark">
        <span class="dh-action-icon"><i class="bi bi-person-plus"></i></span>
        <strong>New registration</strong>
        <small>Encode a new senior, a transfer or an existing OSCA record.</small>
    </a>
    <a href="{{ route('admin.encoder.senior_management.search.records') }}" class="dh-action">
        <span class="dh-action-icon"><i class="bi bi-pencil-square"></i></span>
        <strong>Update senior info</strong>
        <small>Search a record to correct or complete it.</small>
    </a>
    <a href="{{ route('admin.encoder.senior_management.bulk.import') }}" class="dh-action">
        <span class="dh-action-icon"><i class="bi bi-file-earmark-arrow-up"></i></span>
        <strong>Bulk import</strong>
        <small>Upload many records at once from the template.</small>
    </a>
    <a href="{{ route('admin.encoder.pension_roster') }}" class="dh-action">
        <span class="dh-action-icon"><i class="bi bi-cash-coin"></i></span>
        <strong>Pension roster</strong>
        <small>Upload and check the social pension list.</small>
    </a>
</div>

@include('partials.admin_todo')

<div class="dh-grid">
    <section class="dh-card">
        <div class="dh-card-head">
            <h2>My recent encodings</h2>
            <a href="{{ route('admin.encoder.senior_management.search.records') }}" class="dh-link">View all →</a>
        </div>
        @if($enc['recent']->isNotEmpty())
            <div class="table-responsive">
                <table class="dh-table">
                    <thead><tr><th>Name</th><th>Barangay</th><th>Encoded</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach($enc['recent'] as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row->name }}</td>
                                <td>{{ $row->barangay }}</td>
                                <td>{{ $row->when }}</td>
                                <td><span class="dh-pill {{ $row->status[1] }}">{{ $row->status[0] }}</span></td>
                                <td class="text-end">
                                    @if($row->editable)
                                        <a href="{{ route('admin.encoder.senior_management.edit.pending.form', $row->id) }}" class="dh-link">Edit</a>
                                    @else
                                        <a href="{{ route('admin.encoder.senior_management.show', $row->id) }}" class="dh-link">Open</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="dh-empty mb-0">You have not encoded any record yet.</p>
        @endif
    </section>

    <div>
        <section class="dh-card mb-4">
            <div class="dh-card-head">
                <h2>Needs correction</h2>
                <p>Returned records and possible duplicates.</p>
            </div>
            @forelse($enc['corrections'] as $item)
                <div class="dh-note">
                    <strong>{{ $item->name }}</strong>
                    <span>{{ \Illuminate\Support\Str::limit($item->issue, 90) }}</span>
                    <div class="mt-2"><a href="{{ route('admin.encoder.senior_management.show', $item->id) }}" class="dh-link">Fix now →</a></div>
                </div>
            @empty
                <p class="dh-empty mb-0">Nothing to correct. All good!</p>
            @endforelse
        </section>

        <section class="dh-dark">
            <span class="dh-kicker">Activity</span>
            <h2>Today</h2>
            <div class="dh-today">
                <span><b>{{ $enc['today']['encoded'] }}</b><small>Encoded today</small></span>
                <span><b>{{ $enc['today']['week'] }}</b><small>This week</small></span>
                <span><b>{{ $enc['today']['waiting'] }}</b><small>Waiting for review</small></span>
            </div>
        </section>
    </div>
</div>
