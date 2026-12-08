<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeniorDocument extends Model
{
    protected $table = 'senior_documents';

    protected $fillable = [
        'senior_id',
        'doc_type',
        'document_category',
        'service_slug',
        'service_name',
        'file_path',
        'id_number',
        'id_expiry',
        'uploaded_at',
    ];

    public $timestamps = false;

    public function senior()
    {
        return $this->belongsTo(Senior::class);
    }
}
