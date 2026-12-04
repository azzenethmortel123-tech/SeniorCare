@extends('admin.mswdo.layout')

@section('title', 'Masterlists')

@section('content')
    {{-- Masterlists the Encoder sent to the LGU, with the LGU's answer. View and download only. --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="h6 fw-bold mb-1">Masterlist Submissions</h2>
                <small class="text-muted">Senior masterlists the Encoder sent to the LGU, and whether the LGU acknowledged or returned them.</small>
            </div>
            <div class="d-flex flex-wrap gap-1">
                @foreach(['' => 'All', 'submitted' => 'Submitted', 'acknowledged' => 'Acknowledged', 'returned' => 'Returned'] as $value => $label)
                    <a href="{{ route('admin.mswdo.masterlists', $value !== '' ? ['status' => $value] : []) }}" class="btn btn-sm {{ $status === $value ? 'btn-success' : 'btn-outline-success' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Reference</th><th>Title</th><th>Seniors</th><th>Sent by</th><th>Sent</th><th>LGU answer</th><th></th></tr></thead>
                <tbody>
                    @forelse($submissions as $submission)
                        <tr>
                            <td class="fw-semibold">{{ $submission->reference_no }}</td>
                            <td>{{ $submission->title }}</td>
                            <td>{{ number_format((int) $submission->senior_count) }}</td>
                            <td>{{ $submission->submitted_by_name }}</td>
                            <td>{{ optional($submission->submitted_at)->format('M d, Y') }}</td>
                            <td>
                                <span class="badge {{ $submission->status === 'acknowledged' ? 'text-bg-success' : ($submission->status === 'returned' ? 'text-bg-danger' : 'text-bg-warning') }}">{{ $submission->statusLabel() }}</span>
                                @if($submission->lgu_remarks)<small class="d-block text-muted">{{ \Illuminate\Support\Str::limit($submission->lgu_remarks, 80) }}</small>@endif
                            </td>
                            <td class="text-end"><a href="{{ route('admin.mswdo.masterlists.download', $submission->id) }}" class="btn btn-sm btn-outline-success" data-no-loader><i class="bi bi-download"></i> CSV</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No masterlists yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($submissions->hasPages())<div class="card-footer bg-white">{{ $submissions->links() }}</div>@endif
    </div>
@endsection
