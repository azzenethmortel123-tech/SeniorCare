@extends('admin.lgu.layout')

@section('title', $submission->reference_no)
@section('page_title', 'Masterlist ' . $submission->reference_no)

@section('content')
    <a href="{{ route('admin.lgu.masterlists') }}" class="btn btn-outline-secondary btn-sm mb-3" style="width:auto;"><i class="bi bi-arrow-left"></i> Back to list</a>

    
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <section class="osca-panel mb-3">
        <div class="osca-panel-head">
            <div class="osca-panel-title">
                <span class="osca-panel-icon"><i class="bi bi-clipboard-check-fill"></i></span>
                <div>
                    <h2>LGU Acknowledgment</h2>
                    <p>Record whether the masterlist was received properly or needs correction by OSCA.</p>
                </div>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.lgu.masterlists.review', $submission->id) }}" class="osca-panel-body">
            @csrf
            <div class="d-flex flex-wrap gap-3 mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="status" id="ackYes" value="acknowledged" @checked(old('status', $submission->status === 'returned' ? 'returned' : 'acknowledged') === 'acknowledged')>
                    <label class="form-check-label fw-semibold" for="ackYes"><i class="bi bi-check-circle text-success"></i> Acknowledge (tinanggap)</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="status" id="ackReturn" value="returned" @checked(old('status', $submission->status) === 'returned')>
                    <label class="form-check-label fw-semibold" for="ackReturn"><i class="bi bi-arrow-counterclockwise text-danger"></i> Return for correction</label>
                </div>
            </div>
            <label for="lguRemarks" class="form-label small fw-semibold">Remarks <span class="text-muted">(kailangan kapag ibinabalik)</span></label>
            <textarea id="lguRemarks" name="lgu_remarks" class="form-control" rows="3" maxlength="1000" placeholder="e.g. Received, 245 records. / Please fix records without an OSCA ID.">{{ old('lgu_remarks', $submission->lgu_remarks) }}</textarea>
            <div class="d-flex justify-content-end mt-3">
                <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Save response</button>
            </div>
        </form>
    </section>

    @include('partials.masterlist.detail', ['downloadRoute' => 'admin.lgu.masterlists.download'])
@endsection
