<?php

namespace App\Services;

use App\Models\Senior;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * An office user (Encoder, or the Barangay for its own seniors) adds a document to a senior's
 * record. Works for imported seniors without an account too; the senior sees it in My Documents
 * once the account is activated, because the account is linked to the same record.
 */
class SeniorDocumentUpload
{
    public const DOC_TYPES = ['ID Photo', 'Valid ID', 'Barangay Certificate', 'Medical Certificate', 'Others'];

    /** Validates, stores the file and logs who added it. Returns the flash message. */
    public static function store(Request $request, Senior $senior, string $byWhom): string
    {
        $request->validate([
            'doc_type' => ['required', 'string', 'max:100'],
            'document_category' => ['required', Rule::in(['registration', 'photocopy', 'service_requirement', 'other'])],
            'service_slug' => ['nullable', 'required_if:document_category,service_requirement', Rule::in(array_keys(ServiceCatalog::all(true)))],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ]);

        $service = $request->filled('service_slug') ? ServiceCatalog::find($request->service_slug) : null;
        $path = SeniorFiles::store(
            $request->file('document'),
            $service ? 'documents/services/' . $request->service_slug : 'documents/misc'
        );

        $senior->documents()->create([
            'doc_type' => $request->doc_type,
            'document_category' => $request->document_category,
            'service_slug' => $request->service_slug,
            'service_name' => $service['title'] ?? null,
            'file_path' => $path,
            'uploaded_at' => now(),
        ]);

        $what = $request->doc_type . ' (' . ($service['title'] ?? $request->document_category) . ')';
        rescue(fn () => app(AuditLogService::class)->log(
            'uploaded_senior_document', 'senior', $senior->id, trim("{$senior->first_name} {$senior->last_name}"),
            "{$byWhom} uploaded {$what} to the senior's documents."
        ), null, false);

        return "{$what} uploaded for {$senior->first_name}.";
    }
}
