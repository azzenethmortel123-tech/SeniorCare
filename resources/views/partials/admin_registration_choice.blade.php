{{-- First step of registering a senior from an admin portal, same choices as the senior registration.
     Needs $chooseRoute (route name of the register page); optional $bulkImportUrl (shows "May record na"). --}}
<style>
    .reg-choice-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px; }
    .reg-choice { display: flex; flex-direction: column; gap: 8px; padding: 18px; border: 1px solid var(--os-border-strong, #cbd5e1); border-radius: 8px; background: #fff; color: inherit; text-decoration: none; transition: border-color .15s, box-shadow .15s; }
    a.reg-choice:hover { border-color: var(--os-forest-2, #225026); box-shadow: 0 6px 18px rgba(13, 36, 15, .12); }
    .reg-choice-icon { display: inline-flex; width: 42px; height: 42px; align-items: center; justify-content: center; border-radius: 50%; background: #eef7ef; color: var(--os-forest-2, #225026); font-size: 1.2rem; }
    .reg-choice h3 { margin: 0; font-size: 1rem; font-weight: 700; }
    .reg-choice p { margin: 0; color: var(--os-text-2, #64748b); font-size: .86rem; }
    .reg-choice .reg-choice-links { display: flex; flex-wrap: wrap; gap: 6px; margin-top: auto; }
    .reg-choice .reg-choice-links .btn { width: auto !important; height: auto !important; padding: 5px 10px !important; }
</style>
<div class="reg-choice-grid">
    <a href="{{ route($chooseRoute, ['type' => 'new']) }}" class="reg-choice">
        <span class="reg-choice-icon"><i class="bi bi-person-plus-fill"></i></span>
        <h3>New OSCA member</h3>
        <p>No OSCA ID yet. An OSCA ID is issued once approved.</p>
    </a>
    <a href="{{ route($chooseRoute, ['type' => 'transfer']) }}" class="reg-choice">
        <span class="reg-choice-icon"><i class="bi bi-arrow-left-right"></i></span>
        <h3>Transfer</h3>
        <p>Moved to Bansud from another town. Treated as a new applicant and given a new OSCA ID; the old ID is collected.</p>
    </a>
    @if(!empty($bulkImportUrl))
        <div class="reg-choice">
            <span class="reg-choice-icon"><i class="bi bi-person-vcard-fill"></i></span>
            <h3>Already has an OSCA record</h3>
            <p>Already with OSCA and has an OSCA ID, but not yet in the system.</p>
            <div class="reg-choice-links">
                <a href="{{ route($chooseRoute, ['type' => 'existing']) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-person"></i> One record</a>
                <a href="{{ $bulkImportUrl }}" class="btn btn-sm btn-success"><i class="bi bi-upload"></i> Bulk import</a>
            </div>
        </div>
    @else
        <div class="reg-choice" style="background:var(--os-ivory-2, #f8fafc);">
            <span class="reg-choice-icon"><i class="bi bi-person-vcard-fill"></i></span>
            <h3>Already has an OSCA record</h3>
            <p>Seniors who already have an OSCA ID but are not yet in the system are added by the OSCA Encoder (one at a time or by bulk import).</p>
        </div>
    @endif
</div>
