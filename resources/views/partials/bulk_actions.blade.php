{{-- Bulk action bar shared by admin tables. Shows up once rows are ticked.
     Rows:   <input type="checkbox" class="form-check-input osca-bulk-check" name="ids[]" value="ID" form="{{ $formId }}">
     Header: <input type="checkbox" class="form-check-input" data-bulk-all="{{ $formId }}">
     $formId, $action (URL), $noun (e.g. "announcement"), $hint (optional)
     $actions: list of ['name' => field, 'value' => v, 'label', 'icon', 'class' => 'btn-success', 'confirm' => text, 'tone' => success|danger]
               add 'reason' => true to ask for a reason first (needs partials/reject_reason_dialog on the page)
     $fields: optional extra hidden inputs [name => value] --}}
<form method="POST" action="{{ $action }}" id="{{ $formId }}" class="osca-bulkbar" data-bulk-form hidden>
    @csrf
    @foreach($fields ?? [] as $fieldName => $fieldValue)
        <input type="hidden" name="{{ $fieldName }}" value="{{ $fieldValue }}">
    @endforeach
    <div class="osca-bulkbar-info">
        <span class="osca-bulkbar-count"><span data-bulk-count>0</span></span>
        <span>selected <strong>{{ $noun }}</strong> @if(!empty($hint))<small class="d-block text-muted">{{ $hint }}</small>@endif</span>
    </div>
    <div class="osca-bulkbar-actions">
        @foreach($actions as $bulkAction)
            @if(!empty($bulkAction['reason']))
                {{-- Opens partials/reject_reason_dialog, which sends the ticked rows with the reason. --}}
                <button type="button" class="btn btn-sm {{ $bulkAction['class'] ?? 'btn-success' }}"
                        data-reject-url="{{ $action }}" data-reject-bulk-form="{{ $formId }}" data-reject-heading="{{ $bulkAction['label'] }}">
                    <i class="bi {{ $bulkAction['icon'] }}"></i> {{ $bulkAction['label'] }}
                </button>
                @continue
            @endif
            <button type="submit" name="{{ $bulkAction['name'] }}" value="{{ $bulkAction['value'] }}" class="btn btn-sm {{ $bulkAction['class'] ?? 'btn-success' }}"
                    data-confirm="{{ $bulkAction['confirm'] }}" data-confirm-tone="{{ $bulkAction['tone'] ?? 'success' }}" data-confirm-ok="{{ $bulkAction['label'] }}">
                <i class="bi {{ $bulkAction['icon'] }}"></i> {{ $bulkAction['label'] }}
            </button>
        @endforeach
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bulk-clear><i class="bi bi-x-lg"></i> Clear selection</button>
    </div>
</form>

@once
<style>
    .osca-bulkbar { position: sticky; top: 8px; z-index: 30; display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: center; justify-content: space-between; margin: 0 0 12px; padding: 10px 14px; border: 1px solid var(--osca-green-mid, #2f6b38); border-radius: 12px; background: var(--osca-green-tint, var(--os-forest-soft, #f3f8f3)); box-shadow: 0 8px 22px rgba(13, 36, 15, .12); animation: osca-bulk-in .16s ease-out; }
    .osca-bulkbar[hidden] { display: none; }
    .osca-bulkbar-info { display: flex; gap: 10px; align-items: center; color: var(--osca-green-dark, var(--os-forest-hover, #123015)); font-size: .9rem; }
    .osca-bulkbar-count { display: grid; min-width: 34px; height: 34px; padding: 0 8px; place-items: center; border-radius: 10px; background: var(--osca-green, var(--os-forest-2, #1e4d23)); color: #fff; font-weight: 800; }
    .osca-bulkbar-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .osca-bulk-check, [data-bulk-all] { width: 1.15em; height: 1.15em; cursor: pointer; }
    tr:has(.osca-bulk-check:checked) > td { background: var(--os-forest-soft, #f3f8f3) !important; }
    @keyframes osca-bulk-in { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
    @media (max-width: 575.98px) { .osca-bulkbar-actions { width: 100%; } .osca-bulkbar-actions .btn { flex: 1 1 auto; } }
</style>
<script>
    (() => {
        const init = () => document.querySelectorAll('[data-bulk-form]').forEach((form) => {
            const boxes = () => Array.from(document.querySelectorAll('.osca-bulk-check[form="' + form.id + '"]:not(:disabled)'));
            const all = document.querySelector('[data-bulk-all="' + form.id + '"]');
            const count = form.querySelector('[data-bulk-count]');
            const sync = () => {
                const list = boxes();
                const picked = list.filter((box) => box.checked).length;
                count.textContent = picked;
                form.hidden = picked === 0;
                if (all) {
                    all.checked = picked > 0 && picked === list.length;
                    all.indeterminate = picked > 0 && picked < list.length;
                    all.disabled = list.length === 0;
                }
            };
            document.addEventListener('change', (event) => {
                if (event.target === all) boxes().forEach((box) => { box.checked = all.checked; });
                if (event.target === all || event.target.matches?.('.osca-bulk-check[form="' + form.id + '"]')) sync();
            });
            form.querySelector('[data-bulk-clear]').addEventListener('click', () => { boxes().forEach((box) => { box.checked = false; }); sync(); });
            sync();
        });
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    })();
</script>
@endonce
