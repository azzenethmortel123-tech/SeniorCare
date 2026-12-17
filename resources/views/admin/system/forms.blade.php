@extends('layouts.system_admin')

@section('title', 'Printable Forms')
@section('page_title', 'Printable Forms')
@section('page_subtitle', 'Upload the forms admins print for seniors. They appear in the Forms Library.')

@section('content')
@unless($ready)
    <div class="alert alert-warning">Run <strong>database/sql/2026_12_06_printable_forms.sql</strong> (or <code>php artisan migrate</code>) first.</div>
@else
<div class="sa-card mb-3">
    <div class="sa-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-upload me-1"></i> Upload a form</span>
        <a href="{{ route('admin.forms.library') }}" class="btn-sa-outline btn-sm"><i class="bi bi-folder2-open me-1"></i> Open Forms Library</a>
    </div>
    <div class="p-3">
        <form method="POST" action="{{ route('admin.system.forms.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-4">
                <label class="small fw-bold text-muted d-block mb-1" for="formTitle">Name of the form</label>
                <input type="text" id="formTitle" name="title" class="form-control" maxlength="150" value="{{ old('title') }}" placeholder="e.g. Senior Registration Form" required>
            </div>
            <div class="col-md-3">
                <label class="small fw-bold text-muted d-block mb-1" for="formCategory">Category</label>
                <select id="formCategory" name="category" class="form-select">
                    @foreach($categories as $value => $label)<option value="{{ $value }}" @selected(old('category', 'registration') === $value)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="small fw-bold text-muted d-block mb-1" for="formFile">File <span class="fw-normal">(PDF, Word or picture, up to 10 MB)</span></label>
                <input type="file" id="formFile" name="file" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
            </div>
            <div class="col-md-9">
                <input type="text" name="description" class="form-control" maxlength="500" value="{{ old('description') }}" placeholder="Short note (optional), e.g. Print on long bond paper">
            </div>
            <div class="col-md-3 d-grid">
                <button type="submit" class="btn-sa-primary"><i class="bi bi-cloud-arrow-up me-1"></i> Upload</button>
            </div>
        </form>
        <p class="small text-muted mt-2 mb-0"><i class="bi bi-info-circle me-1"></i>A form in <strong>Registration</strong> can also be downloaded by seniors from the registration page ("Printed form"). A <strong>Transfer-in</strong> form shows on the transfer registration (online, printed form page, Encoder and Barangay). A <strong>Transfer-out</strong> form shows on the Barangay archive request when "Transferred" is picked, and on transferred archive requests.</p>
    </div>
</div>

<div class="sa-card">
    <div class="sa-card-header"><i class="bi bi-files me-1"></i> Uploaded forms</div>
    <div class="table-responsive">
        <table class="sa-table">
            <thead><tr><th>Form</th><th>Category</th><th>File</th><th>Shown</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($forms as $form)
                    <tr>
                        <td><strong>{{ $form->title }}</strong>@if($form->description)<div class="small text-muted">{{ $form->description }}</div>@endif</td>
                        <td>{{ $categories[$form->category] ?? 'Other' }}</td>
                        <td><a href="{{ route('forms.file', $form->id) }}" target="_blank" rel="noopener" data-no-loader>{{ $form->file_name }}</a><div class="small text-muted">{{ number_format($form->file_size / 1024) }} KB · {{ \Carbon\Carbon::parse($form->updated_at)->format('M d, Y') }}</div></td>
                        <td>{!! $form->is_active ? '<span class="sa-badge sa-badge-active">Shown</span>' : '<span class="sa-badge sa-badge-inactive">Hidden</span>' !!}</td>
                        <td class="text-end">
                            <button type="button" class="btn-sa-outline btn-sm" data-bs-toggle="collapse" data-bs-target="#editForm{{ $form->id }}"><i class="bi bi-pencil"></i> Edit</button>
                            <form method="POST" action="{{ route('admin.system.forms.destroy', $form->id) }}" class="d-inline" data-confirm="Remove the form &quot;{{ $form->title }}&quot;?" data-confirm-ok="Remove" data-confirm-tone="danger">
                                @csrf<button type="submit" class="btn-sa-outline btn-sm text-danger" aria-label="Remove {{ $form->title }}"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <tr class="collapse" id="editForm{{ $form->id }}">
                        <td colspan="5">
                            <form method="POST" action="{{ route('admin.system.forms.update', $form->id) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                                @csrf
                                <div class="col-md-4"><label class="small fw-bold text-muted d-block mb-1">Name</label><input type="text" name="title" class="form-control form-control-sm" maxlength="150" value="{{ $form->title }}" required></div>
                                <div class="col-md-2"><label class="small fw-bold text-muted d-block mb-1">Category</label>
                                    <select name="category" class="form-select form-select-sm">@foreach($categories as $value => $label)<option value="{{ $value }}" @selected($form->category === $value)>{{ $label }}</option>@endforeach</select></div>
                                <div class="col-md-4"><label class="small fw-bold text-muted d-block mb-1">New file <span class="fw-normal">(optional, replaces the old one)</span></label><input type="file" name="file" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"></div>
                                <div class="col-md-2"><label class="form-check mb-1"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked($form->is_active)> <span class="small">Shown</span></label></div>
                                <div class="col-md-10"><input type="text" name="description" class="form-control form-control-sm" maxlength="500" value="{{ $form->description }}" placeholder="Short note (optional)"></div>
                                <div class="col-md-2 d-grid"><button type="submit" class="btn-sa-primary btn-sm"><i class="bi bi-check-lg"></i> Save</button></div>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No forms uploaded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endunless
@endsection
