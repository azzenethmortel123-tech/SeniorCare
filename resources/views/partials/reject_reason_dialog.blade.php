{{-- Centered pop-up that asks for the reason before rejecting content. The reason is sent to the Encoder.
     One item:  <button type="button" data-reject-url="{{ route(...) }}" data-reject-title="Title">Reject</button>
     Bulk:      <button type="button" data-reject-url="{{ bulk route }}" data-reject-bulk-form="formId">Reject all</button>
                (the ticked rows of that bulk form are sent along with decision=reject) --}}
<dialog class="osca-reject-dialog" id="rejectReasonDialog" aria-labelledby="rejectReasonTitle">
    <form method="POST" action="" id="rejectReasonForm">
        @csrf
        <div data-reject-extra></div>
        <h2 id="rejectReasonTitle"><i class="bi bi-x-circle"></i> <span data-reject-heading>Reject</span></h2>
        <p class="text-muted small mb-2" data-reject-subtitle></p>
        <label for="rejectReasonNote" class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
        <textarea id="rejectReasonNote" name="review_note" class="form-control" rows="3" maxlength="500" required
                  placeholder="What should the Encoder fix? This is sent to them."></textarea>
        <div class="osca-reject-actions">
            <button type="button" class="btn btn-outline-secondary" data-reject-cancel>Cancel</button>
            <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle"></i> Reject</button>
        </div>
    </form>
</dialog>

@once
<style>
    .osca-reject-dialog { width: min(480px, calc(100vw - 32px)); padding: 22px; border: 0; border-top: 6px solid var(--os-danger, #b42318); border-radius: 12px; box-shadow: 0 24px 60px rgba(13, 36, 15, .3); }
    .osca-reject-dialog::backdrop { background: rgba(13, 36, 15, .5); }
    .osca-reject-dialog h2 { margin: 0 0 6px; color: #17231b; font-size: 1.15rem; font-weight: 700; }
    .osca-reject-dialog h2 i { color: var(--os-danger, #b42318); }
    .osca-reject-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 16px; }
</style>
<script>
    (() => {
        const dialog = document.getElementById('rejectReasonDialog');
        const form = document.getElementById('rejectReasonForm');
        const extra = form.querySelector('[data-reject-extra]');
        const note = document.getElementById('rejectReasonNote');
        const hidden = (name, value) => Object.assign(document.createElement('input'), { type: 'hidden', name, value });

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-reject-url]');
            if (!trigger) return;
            event.preventDefault();
            extra.replaceChildren();
            form.action = trigger.dataset.rejectUrl;

            let subtitle = trigger.dataset.rejectTitle || '';
            if (trigger.dataset.rejectBulkForm) {
                const picked = Array.from(document.querySelectorAll('.osca-bulk-check[form="' + trigger.dataset.rejectBulkForm + '"]:checked'));
                if (!picked.length) return;
                picked.forEach((box) => extra.append(hidden('ids[]', box.value)));
                extra.append(hidden('decision', 'reject'));
                subtitle = picked.length + ' selected item(s). The same reason is sent for all of them.';
            }
            form.querySelector('[data-reject-heading]').textContent = trigger.dataset.rejectHeading || 'Reject';
            form.querySelector('[data-reject-subtitle]').textContent = subtitle;
            note.value = '';
            dialog.showModal();
            note.focus();
        });
        dialog.querySelector('[data-reject-cancel]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    })();
</script>
@endonce
