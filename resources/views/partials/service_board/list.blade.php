{{-- Every service by category with its counts; "View" opens who applied.
     Needs $rows, $categories, $allUrl. Optional $emptyText. --}}
@include('partials.service_board.track')
<div class="sb-card" id="service-applications">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="sb-card-title"><i class="bi bi-file-earmark-text text-success me-2"></i>Service Applications</h2>
        <a href="{{ $allUrl }}" class="btn btn-sm btn-outline-success"><i class="bi bi-list-ul me-1"></i> All applications</a>
    </div>
    <div class="svc-cat-bar mb-3">
        <div class="outcome-tabs m-0" role="tablist" aria-label="Category">
            <button type="button" class="outcome-tab active" data-svc-cat="">All</button>
            @foreach($categories as $category)
                <button type="button" class="outcome-tab" data-svc-cat="{{ $category }}">{{ $category }}</button>
            @endforeach
        </div>
        <div class="input-group svc-search">
            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
            <input type="search" class="form-control bg-light border-start-0 ps-0" placeholder="Search service..." data-svc-search aria-label="Search service">
        </div>
    </div>
    <div class="table-responsive">
        <table class="table sb-table align-middle mb-0" id="serviceList">
            <thead>
                <tr>
                    <th>Service</th>
                    <th>Category</th>
                    <th>Office / Agency</th>
                    <th class="text-center">Processing</th>
                    <th class="text-center">Claimed</th>
                    <th class="text-center">Rejected</th>
                    <th class="text-end">Applicants</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr data-svc-row data-category="{{ $row['category'] }}" data-title="{{ mb_strtolower($row['title']) }}">
                        <td class="fw-semibold">
                            {{ $row['title'] }}
                            @unless($row['active'])<span class="badge text-bg-light border ms-1">Closed</span>@endunless
                            @if($row['subclass'])<small class="d-block text-muted fw-normal">{{ $row['subclass'] }}</small>@endif
                        </td>
                        <td data-label="Category"><span class="badge text-bg-light border fw-semibold">{{ $row['category'] }}</span></td>
                        <td data-label="Office">{{ $row['office'] }}@if(!empty($row['note']))<small class="d-block text-muted">{{ $row['note'] }}</small>@endif</td>
                        <td class="text-center" data-label="Processing"><span class="svc-count is-warning">{{ number_format($row['counts']['processing']) }}</span></td>
                        <td class="text-center" data-label="Claimed"><span class="svc-count is-success">{{ number_format($row['counts']['claimed']) }}</span></td>
                        <td class="text-center" data-label="Rejected"><span class="svc-count is-danger">{{ number_format($row['counts']['rejected']) }}</span></td>
                        <td class="text-end">
                            <a href="{{ $row['url'] }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> View ({{ number_format($row['counts']['total']) }})</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">{{ $emptyText ?? 'No services yet.' }}</td></tr>
                @endforelse
                <tr data-svc-empty hidden><td colspan="7" class="text-center text-muted py-4">No service matches.</td></tr>
            </tbody>
        </table>
    </div>
</div>
@once
<script>
    // Service list: category tabs and search, without reloading.
    document.addEventListener('DOMContentLoaded', () => {
        const rows = [...document.querySelectorAll('[data-svc-row]')];
        const search = document.querySelector('[data-svc-search]');
        if (!rows.length || !search) return;
        let category = '';
        const apply = () => {
            const term = (search.value || '').trim().toLowerCase();
            let shown = 0;
            rows.forEach((row) => {
                const show = (!category || row.dataset.category === category) && (!term || row.dataset.title.includes(term));
                row.hidden = !show;
                if (show) shown++;
            });
            document.querySelector('[data-svc-empty]').hidden = shown > 0;
        };
        document.querySelectorAll('[data-svc-cat]').forEach((tab) => tab.addEventListener('click', () => {
            category = tab.dataset.svcCat;
            document.querySelectorAll('[data-svc-cat]').forEach((t) => t.classList.toggle('active', t === tab));
            apply();
        }));
        search.addEventListener('input', apply);
    });
</script>
@endonce
