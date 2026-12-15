{{-- History of a health referral, newest first. Needs $updates (from HealthReferrals::history). --}}
@php
    $who = ['head_admin' => 'OSCA Head', 'barangay_admin' => 'Barangay', 'senior' => 'Senior'];
@endphp
<ol class="hr-timeline">
    @forelse($updates as $update)
        <li class="hr-item is-{{ $update->author_type }}">
            <span class="hr-dot"><i class="bi {{ $update->author_type === 'senior' ? 'bi-person-fill' : ($update->author_type === 'barangay_admin' ? 'bi-house-heart-fill' : 'bi-hospital-fill') }}"></i></span>
            <div class="hr-body">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <strong>{{ $update->author_name ?: ($who[$update->author_type] ?? 'Admin') }}</strong>
                    <span class="badge text-bg-light border">{{ $who[$update->author_type] ?? 'Admin' }}</span>
                    @if($update->status)<span class="badge {{ \App\Services\HealthReferrals::badge($update->status) }}">{{ \App\Services\HealthReferrals::label($update->status) }}</span>@endif
                    <small class="text-muted ms-auto">{{ \Carbon\Carbon::parse($update->created_at)->format('M d, Y g:i A') }}</small>
                </div>
                @if($update->checkup_date)<div class="small text-muted mt-1"><i class="bi bi-calendar-check"></i> Check-up date: {{ \Carbon\Carbon::parse($update->checkup_date)->format('M d, Y') }}</div>@endif
                @if($update->remarks)<p class="mb-0 mt-2" style="white-space: pre-line">{{ $update->remarks }}</p>@endif
                @if($update->files->isNotEmpty())
                    <div class="hr-files">
                        @foreach($update->files as $file)
                            <a href="{{ route('health_referrals.file', $file->id) }}" target="_blank" rel="noopener" class="hr-file" data-no-loader>
                                <i class="bi {{ str_contains((string) $file->mime, 'pdf') ? 'bi-file-earmark-pdf-fill' : 'bi-file-earmark-image-fill' }}"></i>
                                <span><strong>{{ \App\Services\HealthReferrals::FILE_KINDS[$file->kind] ?? 'File' }}</strong><small>{{ \Illuminate\Support\Str::limit($file->original_name, 34) }}</small></span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </li>
    @empty
        <li class="text-muted">No updates yet.</li>
    @endforelse
</ol>

@once
<style>
    .hr-timeline { position: relative; margin: 0; padding: 0; list-style: none; }
    .hr-timeline::before { content: ""; position: absolute; top: 6px; bottom: 6px; left: 17px; width: 2px; background: var(--os-beige, #dbe5dc); }
    .hr-item { position: relative; display: flex; gap: 12px; padding-bottom: 14px; }
    .hr-dot { position: relative; z-index: 1; display: grid; flex: 0 0 36px; width: 36px; height: 36px; place-items: center; border-radius: 50%; background: var(--os-forest-2, #225026); color: #fff; }
    .hr-item.is-barangay_admin .hr-dot { background: var(--os-amber, #c9a227); color: #1f2a12; }
    .hr-item.is-senior .hr-dot { background: var(--os-forest-soft, #e8f3ea); color: var(--os-forest-2, #225026); border: 2px solid var(--os-forest-2, #225026); }
    .hr-body { flex: 1 1 auto; min-width: 0; padding: 10px 12px; border: 1px solid var(--os-beige, #dbe5dc); border-radius: 10px; background: #fff; }
    .hr-files { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
    .hr-file { display: inline-flex; gap: 8px; align-items: center; max-width: 100%; padding: 6px 10px; border: 1px solid #cfe0d1; border-radius: 8px; background: var(--os-forest-soft, #f4faf5); color: var(--os-forest-2, #225026); text-decoration: none; }
    .hr-file:hover { background: var(--os-forest-soft, #e8f3ea); }
    .hr-file i { font-size: 1.3rem; }
    .hr-file span { display: flex; flex-direction: column; min-width: 0; line-height: 1.15; }
    .hr-file small { overflow: hidden; color: var(--os-text-2, #64748b); font-size: .78rem; text-overflow: ellipsis; white-space: nowrap; }
</style>
@endonce
