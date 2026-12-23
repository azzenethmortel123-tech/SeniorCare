{{-- Office upload of a document to a senior's record (Encoder, or the Barangay for its own seniors).
     Needs $uploadAction (the form URL). Works for imported seniors without an account too. --}}
<div class="sp-card mt-3" id="docs-tab">
    <div class="sp-card-title"><i class="bi bi-upload"></i> Upload a Document</div>
    <div class="sp-card-body">
    <form action="{{ $uploadAction }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-start">
        @csrf
        <div class="col-12 col-md-3">
            <label class="small fw-bold text-muted d-block mb-1" for="docCategory">Category</label>
            <select name="document_category" id="docCategory" class="form-select form-select-sm document-category" required>
                <option value="registration">Registration</option>
                <option value="photocopy">Photocopy</option>
                <option value="service_requirement">Service submission</option>
                <option value="other">Other</option>
            </select>
        </div>
        <div class="col-12 col-md-3">
            <label class="small fw-bold text-muted d-block mb-1" for="docType">Document Type</label>
            <select name="doc_type" id="docType" class="form-select form-select-sm" required>
                @foreach(\App\Services\SeniorDocumentUpload::DOC_TYPES as $docType)
                    <option value="{{ $docType }}">{{ $docType }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-3">
            <label class="small fw-bold text-muted d-block mb-1" for="docService">Submitted for Service</label>
            <select name="service_slug" id="docService" class="form-select form-select-sm service-select" disabled>
                <option value="">Not service-related</option>
                @foreach(\App\Services\ServiceCatalog::all(true) as $slug => $service)
                    <option value="{{ $slug }}">{{ $service['title'] }}</option>
                @endforeach
            </select>
            @error('service_slug')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-3">
            <label class="small fw-bold text-muted d-block mb-1" for="docFile">Choose File</label>
            <input type="file" name="document" id="docFile" class="form-control form-control-sm @error('document') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png" required>
            @error('document')<div class="invalid-feedback d-block">{{ $message }}</div>@else<div class="form-text small">PDF, JPG or PNG, up to 3 MB.</div>@enderror
        </div>
        <div class="col-12 col-md-3 align-self-end">
            <button type="submit" class="btn btn-success w-100 btn-sm">
                <i class="bi bi-upload me-1"></i> Upload
            </button>
        </div>
    </form>
    </div>
</div>
<script>
    document.querySelectorAll('.document-category').forEach(function (category) {
        category.addEventListener('change', function () {
            const service = this.closest('form').querySelector('.service-select');
            const required = this.value === 'service_requirement';
            service.required = required;
            service.disabled = !required;
            if (!required) service.value = '';
        });
    });
</script>
