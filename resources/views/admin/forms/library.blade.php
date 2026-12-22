@extends(admin_layout())
@section('title', 'Forms Library')
@section('page_title', 'Forms Library')
@section('page_subtitle', "Printable forms for seniors' applications and registration")
@section('topbar_actions')
    @if($canManage)<a class="btn btn-sm btn-outline-success" href="{{ route('admin.system.forms') }}"><i class="bi bi-upload"></i> Manage forms</a>@endif
@endsection

@section('content')
<style>
    .fl-search { display: flex; gap: 8px; margin-bottom: 18px; }
    .fl-search input { flex: 1 1 auto; height: 44px; padding: 0 14px; border: 1px solid var(--os-beige, #dbe5dc); border-radius: 10px; font-size: .95rem; }
    .fl-search input:focus { outline: 2px solid rgba(201, 162, 39, .5); border-color: var(--os-amber, #c9a227); }
    .fl-group { margin: 20px 0 10px; color: var(--os-forest-2, #225026); font-size: .8rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
    .fl-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 14px; }
    .fl-card { display: flex; flex-direction: column; gap: 12px; padding: 16px; border: 1px solid var(--os-beige, #dbe5dc); border-radius: 14px; background: #fff; box-shadow: 0 2px 8px rgba(18, 48, 21, .05); }
    .fl-card .fl-top { display: flex; gap: 12px; align-items: flex-start; }
    .fl-card .fl-icon { display: grid; flex: 0 0 46px; width: 46px; height: 46px; place-items: center; border-radius: 12px; background: var(--os-forest-soft, #e8f3ea); color: var(--os-forest-2, #225026); font-size: 1.35rem; }
    .fl-card .fl-icon.is-pdf { background: #fbe9e7; color: #b3261e; }
    .fl-card .fl-icon.is-word { background: #e7effb; color: #1d4f9c; }
    .fl-card strong { display: block; color: var(--os-forest, #17381a); line-height: 1.3; }
    .fl-card small { display: block; color: var(--os-text-2, #64748b); word-break: break-word; }
    .fl-card .fl-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: auto; }
    .fl-empty { padding: 36px; border: 1px dashed var(--os-beige, #dbe5dc); border-radius: 14px; background: #fff; color: var(--os-text-2, #64748b); text-align: center; }
</style>

<form class="fl-search" method="GET" action="{{ route('admin.forms.library') }}">
    <input type="search" name="q" value="{{ $search }}" placeholder="Search a form or service..." aria-label="Search forms" data-suggest="page">
    <button type="submit" class="btn btn-success px-4"><i class="bi bi-search"></i> Search</button>
</form>

@forelse($groups as $group => $forms)
    <h2 class="fl-group">{{ $group }}</h2>
    <div class="fl-grid">
        @foreach($forms as $form)
            @php
                $name = strtolower($form->file_name);
                [$iconClass, $icon] = str_ends_with($name, '.pdf')
                    ? ['is-pdf', 'bi-file-earmark-pdf']
                    : (preg_match('/\.docx?$/', $name) ? ['is-word', 'bi-file-earmark-word'] : ['', 'bi-file-earmark-image']);
            @endphp
            <article class="fl-card">
                <div class="fl-top">
                    <span class="fl-icon {{ $iconClass }}"><i class="bi {{ $icon }}"></i></span>
                    <div>
                        <strong data-suggest-item="{{ $form->title }}">{{ $form->title }}</strong>
                        @if($form->note)<small>{{ $form->note }}</small>@endif
                        <small>{{ $form->file_name }}</small>
                    </div>
                </div>
                <div class="fl-actions">
                    @if($form->printable)
                        <a class="btn btn-sm btn-success" href="{{ $form->open }}" target="_blank" rel="noopener" data-no-loader><i class="bi bi-printer"></i> Open &amp; print</a>
                    @endif
                    <a class="btn btn-sm btn-outline-success" href="{{ $form->download }}" data-no-loader><i class="bi bi-download"></i> Download</a>
                </div>
            </article>
        @endforeach
    </div>
@empty
    @include('partials.empty_state', ['icon' => 'bi-folder2-open', 'boxed' => true,
        'title' => $search !== '' ? 'No form matches "' . $search . '".' : 'No forms yet',
        'text' => $search !== '' ? null : 'The System Admin uploads forms, and the forms of the services appear here.'])
@endforelse
@endsection
