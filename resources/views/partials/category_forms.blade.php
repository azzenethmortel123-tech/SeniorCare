{{--
    Print buttons for the uploaded forms of one category, shown where the work happens.
    Needs $category ('transfer_in'|'transfer_out'); optional $tl (Tagalog text for seniors), $compact (buttons only).
--}}
@php
    $categoryForms = \App\Http\Controllers\FormsLibraryController::formsFor($category);
    $tl = $tl ?? false;
    $isSystemAdmin = session('role') === 'system_admin';
@endphp
@if($categoryForms->isNotEmpty())
    <span class="d-inline-flex flex-wrap gap-2 align-items-center">
        @foreach($categoryForms as $categoryForm)
            @php $canPrint = \App\Http\Controllers\FormsLibraryController::printable($categoryForm->file_name); @endphp
            <a href="{{ route('forms.file', $canPrint ? $categoryForm->id : ['id' => $categoryForm->id, 'download' => 1]) }}"
               @if($canPrint) target="_blank" rel="noopener" @endif data-no-loader
               class="btn btn-sm btn-outline-success text-nowrap" title="{{ $categoryForm->file_name }}">
                <i class="bi {{ $canPrint ? 'bi-printer' : 'bi-download' }} me-1"></i>{{ $tl ? ($canPrint ? 'I-print: ' : 'I-download: ') : ($canPrint ? 'Print: ' : 'Download: ') }}{{ $categoryForm->title }}
            </a>
        @endforeach
    </span>
@elseif(empty($compact))
    <small class="text-muted d-block">
        {{ $tl ? 'Wala pang naka-upload na form. Kumuha na lang sa iyong Barangay o sa OSCA Office.' : 'No form uploaded yet.' }}
        @if($isSystemAdmin)<a href="{{ route('admin.system.forms') }}">Upload it in Printable Forms</a>.@elseif(!$tl) The System Admin uploads it in Printable Forms.@endif
    </small>
@endif
