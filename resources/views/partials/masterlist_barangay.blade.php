{{--
    A barangay drop-down above a masterlist, in place of the long rows of barangay buttons.
    $mlBarangays: list of ['label', 'count', 'url', 'active']. $mlLabel (optional): "Barangay" by default.
--}}
@once
<style>
    .ml-brgy { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center; padding: 10px 16px; border-bottom: 1px solid #e3e8e4; }
    .ml-brgy label { margin: 0; color: #5b6b5e; font-size: .74rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
    .ml-brgy select { width: auto; min-width: 230px; max-width: 100%; height: 36px; padding: 4px 32px 4px 10px; border: 1px solid #c9d3ca; border-radius: 9px; color: #17381a; font-size: .88rem; font-weight: 600; }
    @media (max-width: 575.98px) {
        .ml-brgy select { flex: 1 1 100%; min-width: 0; }
    }
    @media print { .ml-brgy { display: none !important; } }
</style>
@endonce

    <div class="ml-brgy">
        <label for="mlBarangay"><i class="bi bi-geo-alt me-1"></i>{{ $mlLabel ?? 'Barangay' }}</label>
        <select id="mlBarangay" onchange="if (this.value) window.location.href = this.value" aria-label="{{ $mlLabel ?? 'Barangay' }}">
            @foreach($mlBarangays as $option)
                <option value="{{ $option['url'] }}" @selected($option['active'])>{{ $option['label'] }} ({{ number_format($option['count']) }})</option>
            @endforeach
        </select>
    </div>
