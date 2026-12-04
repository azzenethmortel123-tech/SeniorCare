@extends('admin.encoder.layout')

@section('title', 'Pension Roster')
@section('page_title', 'Social Pension Roster')
@section('page_subtitle', 'Upload the official list of social pension beneficiaries, then submit it to the OSCA Head.')

@section('styles')
<style>
        :root { --ink: #172b4d; --muted: #64748b; --line: #dbe3ed; --canvas: #f3f6fa; --brand: #176b55; }
        .panel { padding: 20px; margin-top: 18px; background: #fff; border: 1px solid var(--line); border-radius: 12px; }
        .eyebrow { color: var(--brand); font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .subtitle, .text-muted { color: var(--muted) !important; }
        .step-number { width: 28px; height: 28px; display: inline-grid; place-items: center; border-radius: 50%; background: #e7f3ef; color: var(--brand); font-weight: 700; flex: 0 0 auto; }
        .instructions { background: #f8fafc; border: 1px solid var(--line); border-radius: 10px; }
        .table { font-size: 13px; }
        .table th { white-space: nowrap; background: #f8fafc; color: #334155; }
        .status-pill { display: inline-block; border-radius: 999px; padding: 4px 10px; font-size: 11px; font-weight: 700; text-transform: capitalize; }
        .status-preview { background: #e2e8f0; color: #334155; }
        .status-submitted { background: #dbeafe; color: #1d4ed8; }
        .status-returned { background: #fee2e2; color: #b91c1c; }
        .status-active { background: #dcfce7; color: #166534; }
        .status-superseded { background: #f1f5f9; color: #64748b; }
        .row-edit { min-width: 720px; }
        .matched-name { font-weight: 600; }
        .batch-table td { vertical-align: middle; }
</style>
@endsection

@section('content')
    <p class="text-muted mb-3">Upload the official beneficiary list for OSCA review.</p>
    
    @include('partials.admin_todo')

    @if(session('success'))<div class="alert alert-success mt-3 mb-0">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger mt-3 mb-0">{{ $errors->first() }}</div>@endif

    <section class="panel" aria-labelledby="uploadHeading">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <div class="eyebrow mb-1">Step 1</div>
                <h2 class="h5 mb-1" id="uploadHeading">Prepare and upload the official list</h2>
                <p class="subtitle mb-0">The roster is matched to existing OSCA records. Uploading does not create or edit senior master records.</p>
                <p class="small text-muted mt-2 mb-0">After all rows match, provide the budget and standard pension amount for this release before submitting it to OSCA Head. These values are not entered in the spreadsheet.</p>
            </div>
            <a class="btn btn-outline-success" href="{{ route('admin.encoder.pension_roster.template') }}">
                Download Excel template
            </a>
        </div>

        <div class="instructions p-3 mt-3 mb-3">
            <div class="fw-semibold mb-2">Template column headers (keep all five)</div>
            <div class="d-flex flex-wrap gap-2 mb-2">
                <code>OSCA ID No</code>
                <code>First Name</code>
                <code>Middle Name</code>
                <code>Last Name</code>
                <code>Birthdate</code>
            </div>
            <div class="small text-muted">
                First Name, Last Name, and Birthdate are required. Middle Name is optional.
                OSCA ID No may be left blank only when the name and birthdate can identify the existing record.
                Keep the header row unchanged and upload an .xlsx file (maximum 10 MB).
            </div>
        </div>

        <form method="POST" action="{{ route('admin.encoder.pension_roster.upload') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <div class="col-12 col-md-8">
                <label class="form-label fw-semibold" for="rosterFile">Official pension beneficiary list</label>
                <input class="form-control" type="file" id="rosterFile" name="roster_file" accept=".xlsx" required>
            </div>
            <div class="col-12 col-md-4 col-lg-3">
                <button class="btn btn-success w-100" type="submit">Upload and preview</button>
            </div>
        </form>
    </section>

    <section class="panel" aria-labelledby="batchesHeading">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <div class="eyebrow mb-1">Step 2</div>
                <h2 class="h5 mb-0" id="batchesHeading">Roster batches</h2>
            </div>
            <span class="badge rounded-pill text-bg-light border">{{ $imports->count() }} batch(es)</span>
        </div>

        <div class="table-responsive">
            <table class="table batch-table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Source file</th><th>Status</th><th>Matched rows</th><th>Last updated</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                @forelse($imports as $import)
                    @php($statusClass = in_array($import->status, ['preview', 'submitted', 'returned', 'active', 'superseded'], true) ? 'status-' . $import->status : 'status-preview')
                    @php($matchPercent = $import->row_count > 0 ? min(100, (int) round($import->matched_count / $import->row_count * 100)) : 0)
                    <tr>
                        <td class="fw-semibold">{{ $import->file_name }}</td>
                        <td><span class="status-pill {{ $statusClass }}">{{ str_replace('_', ' ', $import->status) }}</span></td>
                        <td style="min-width:150px">
                            <div class="d-flex justify-content-between small mb-1">
                                <span>{{ $import->matched_count }} / {{ $import->row_count }}</span>
                                <span>{{ $matchPercent }}%</span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="Matched rows" aria-valuenow="{{ $matchPercent }}" aria-valuemin="0" aria-valuemax="100" style="height:6px">
                                <div class="progress-bar bg-success" style="width: {{ $matchPercent }}%"></div>
                            </div>
                        </td>
                        <td class="text-muted">{{ \Illuminate\Support\Carbon::parse($import->updated_at)->format('M j, Y g:i A') }}</td>
                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.encoder.pension_roster', ['import_id' => $import->id]) }}">View batch</a></td>
                    </tr>
                    @if($import->review_note)
                        <tr><td colspan="5" class="pt-0 border-top-0"><small class="text-danger">OSCA review note: {{ $import->review_note }}</small></td></tr>
                    @endif
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-5">No roster batches yet. Download the template to get started.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($selectedBatch)
        <section class="panel" aria-labelledby="batchDetailsHeading">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <div class="eyebrow mb-1">Step 3 · Review matches</div>
                    <h2 class="h5 mb-1" id="batchDetailsHeading">{{ $selectedBatch->file_name }}</h2>
                    <div class="small text-muted">{{ $selectedBatch->matched_count }} of {{ $selectedBatch->row_count }} rows matched</div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="status-pill status-{{ in_array($selectedBatch->status, ['preview', 'submitted', 'returned', 'active', 'superseded'], true) ? $selectedBatch->status : 'preview' }}">
                        {{ str_replace('_', ' ', $selectedBatch->status) }}
                    </span>
                </div>
            </div>

            @if($selectedBatch->review_note)
                <div class="alert alert-warning mt-3 mb-0"><strong>OSCA review note:</strong> {{ $selectedBatch->review_note }}</div>
            @endif

            @if(in_array($selectedBatch->status, ['preview', 'returned'], true))
                <form method="POST" action="{{ route('admin.encoder.pension_roster.submit', $selectedBatch->id) }}" class="instructions p-3 mt-3">
                    @csrf
                    <h3 class="h6 mb-3">Release details for OSCA Head</h3>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="releaseTitle">Release title</label>
                            <input class="form-control" id="releaseTitle" name="release_title" maxlength="255"
                                   value="{{ old('release_title', $selectedBatch->release_title ?: ('Social Pension — ' . pathinfo($selectedBatch->file_name, PATHINFO_FILENAME))) }}" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="fundingLevel">Funding source</label>
                            <select class="form-select" id="fundingLevel" name="funding_level" required>
                                <option value="">Select source</option>
                                @foreach(config('portal_content.allowance_funding_levels') as $key => $label)
                                    <option value="{{ $key }}" @selected(old('funding_level', $selectedBatch->funding_level) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="fundingAgency">Funding agency (if applicable)</label>
                            <input class="form-control" id="fundingAgency" name="funding_agency" maxlength="150"
                                   value="{{ old('funding_agency', $selectedBatch->funding_agency) }}" placeholder="e.g. DSWD">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="totalBudget">Total available budget (₱)</label>
                            <input class="form-control" type="number" id="totalBudget" name="total_budget" min="0.01" max="9999999999.99" step="0.01"
                                   value="{{ old('total_budget', $selectedBatch->total_budget) }}" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="monthlyAmount">Standard amount per senior per month (₱)</label>
                            <input class="form-control" type="number" id="monthlyAmount" name="social_pension_monthly_amount"
                                   min="{{ config('social_pension.minimum_monthly_stipend') }}" max="999999.99" step="0.01"
                                   value="{{ old('social_pension_monthly_amount', $selectedBatch->social_pension_monthly_amount ?: config('social_pension.minimum_monthly_stipend')) }}" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="coverageMonths">Coverage months</label>
                            <input class="form-control" type="number" id="coverageMonths" name="social_pension_coverage_months" min="1" max="12" step="1"
                                   value="{{ old('social_pension_coverage_months', $selectedBatch->social_pension_coverage_months ?: 1) }}" required>
                        </div>
                    </div>
                    <p class="small text-muted mt-3 mb-3">The budget must cover the standard monthly amount for every matched beneficiary and selected month. Head will set the payout date; amount details cannot be changed after submission.</p>
                    @if((int) $selectedBatch->matched_count === (int) $selectedBatch->row_count && $selectedBatch->row_count > 0)
                        <button class="btn btn-primary" type="submit">Submit roster and budget to OSCA Head</button>
                    @else
                        <span class="text-danger small">Resolve every unmatched, duplicate, or ineligible row before submission.</span>
                    @endif
                </form>
            @elseif($selectedBatch->status === 'submitted')
                <div class="instructions p-3 mt-3">
                    <div class="fw-semibold">Submitted release details</div>
                    <div class="small mt-1">
                        {{ $selectedBatch->release_title }} · {{ config('portal_content.allowance_funding_levels.' . $selectedBatch->funding_level) }}
                        {{ $selectedBatch->funding_agency ? '— ' . $selectedBatch->funding_agency : '' }}
                        · Budget ₱{{ number_format((float) $selectedBatch->total_budget, 2) }}
                        · ₱{{ number_format((float) $selectedBatch->social_pension_monthly_amount, 2) }}/month for {{ $selectedBatch->social_pension_coverage_months }} month(s)
                    </div>
                </div>
            @endif

            <div class="table-responsive mt-3">
                <table class="table table-bordered align-middle mb-0">
                    <thead><tr><th style="width:72px">Excel row</th><th>Uploaded details</th><th>Match result</th></tr></thead>
                    <tbody>
                    @foreach($selectedBatch->entries as $entry)
                        <tr>
                            <td>{{ $entry->row_number }}</td>
                            <td>
                                @if(in_array($selectedBatch->status, ['preview', 'returned'], true))
                                    <form method="POST" action="{{ route('admin.encoder.pension_roster.entries.update', [$selectedBatch->id, $entry->id]) }}" class="row-edit d-flex flex-wrap gap-2 align-items-center">
                                        @csrf
                                        <input class="form-control form-control-sm" name="provided_osca_id" value="{{ $entry->provided_osca_id }}" placeholder="OSCA ID (optional)" aria-label="OSCA ID" style="width:155px">
                                        <input class="form-control form-control-sm" name="first_name" value="{{ $entry->first_name }}" placeholder="First name" aria-label="First name" required style="width:145px">
                                        <input class="form-control form-control-sm" name="middle_name" value="{{ $entry->middle_name }}" placeholder="Middle name" aria-label="Middle name" style="width:145px">
                                        <input class="form-control form-control-sm" name="last_name" value="{{ $entry->last_name }}" placeholder="Last name" aria-label="Last name" required style="width:145px">
                                        <input class="form-control form-control-sm" type="date" name="birthdate" value="{{ $entry->birthdate }}" aria-label="Birthdate" required style="width:150px">
                                        <button class="btn btn-outline-primary btn-sm" type="submit">Save row</button>
                                    </form>
                                @else
                                    <div class="matched-name">{{ trim("{$entry->first_name} {$entry->middle_name} {$entry->last_name}") }}</div>
                                    <small class="text-muted">{{ $entry->provided_osca_id ?: 'No OSCA ID provided' }} · {{ $entry->birthdate }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="status-pill {{ $entry->status === 'matched' ? 'status-active' : 'status-returned' }}">
                                    {{ str_replace('_', ' ', $entry->status) }}
                                </span>
                                @if($entry->matched_osca_id)
                                    <div class="small mt-1">OSCA {{ $entry->matched_osca_id }} · {{ $entry->barangay_name ?? 'Unassigned' }}</div>
                                @endif
                                @if($entry->reason)<div class="small text-danger mt-1">{{ $entry->reason }}</div>@endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
