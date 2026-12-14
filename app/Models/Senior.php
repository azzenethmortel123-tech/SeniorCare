<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
/**
 * @property int|null $has_osca_id
 * @property string|null $osca_id_no
 * @property string|null $org_affiliated
 * @property string|null $org_position
 * @property string|null $org_officer_name
 * @property string|null $org_officer_position
 * @property int $info_certified
 * @property string|null $certified_at
 * @property string|null $registered_by_type
 * @property int|null $registered_by_id
 * @property string $status
 * @property int $active
 * @property string|null $has_illnesses
 * @property string|null $reject_reason
 */
class Senior extends Model
{
    /** mobility_status => what the senior sees */
    public const MOBILITY = [
        'Ambulatory' => 'Nakakalakad nang mag-isa',
        'Needs assistance' => 'Kailangan ng tulong sa paglalakad (tungkod, wheelchair o alalay)',
        'Bedridden' => 'Nakaratay / bedridden',
    ];

    /** Same choices in English, for the admin pages. */
    public const MOBILITY_EN = [
        'Ambulatory' => 'Can walk unaided',
        'Needs assistance' => 'Needs help walking (cane, wheelchair, or assistance)',
        'Bedridden' => 'Bedridden',
    ];

    use HasFactory;

    protected $table = 'seniors';

    protected $fillable = [
        // OSCA
        'has_osca_id',
        'osca_id_no',
        'osca_id_normalized',
        'reference_identity_hash',
        'address_line',
        'account_claim_status',
        'registration_type',
        'transferred_from',
        'transfer_osca_id_no',
        'osca_id_duplicate_of',
        'possible_duplicate_of',
        'ip_verified_at',
        'ip_verified_by',

        // Personal
        'last_name',
        'first_name',
        'middle_name',
        'birthdate',
        'age',
        'birthplace',
        'gender',
        'civil_status',
        'spouse_name',
        'weight_kg',
        'height_in',

        // Address
        'barangay_id',
        'sitio_zone_id',

        // Socio-economic
        'annual_income',
        'education_level',
        'course_taken',
        'vocational',
        'language_used',
        'skills',
        'receives_pension',
        'pension_source',

        // Account / contact
        'username',
        'password',
        'email',
        'phone',
        'document_path',

        // Flags / status
        'has_illnesses',
        'status',
        'active',
        'reject_reason',
        'reject_stage',
        'resubmission_allowed',
        'interview_at',
        'deactivation_reason',
        'deactivated_at',

        // Masterlist columns (Search Records / printable list)
        'ip_status',
        'social_pensioner',
        'sss_gsis_pvao',
        'has_philhealth',
        'philhealth_no',
        'is_pwd',
        'is_validated',
        'is_deceased',
        'remarks',

        // Organization
        'org_affiliated',
        'org_position',
        'org_officer_name',
        'org_officer_position',

        // Affirmation + registered by
        'info_certified',
        'certified_at',
        'registered_by_type',
        'registered_by_id',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'birthdate'         => 'date',
        'certified_at'      => 'date',
        'interview_at'      => 'datetime',
        'deactivated_at'    => 'datetime',
        'age'               => 'integer',
        'weight_kg'         => 'decimal:2',
        'height_in'         => 'decimal:2',
        'has_osca_id'       => 'boolean',
        'info_certified'    => 'boolean',
        'active'            => 'boolean',
        'is_validated'      => 'boolean',
        'resubmission_allowed' => 'boolean',
        'is_pwd'            => 'boolean',
        'is_deceased'       => 'boolean',
        'id_ocr_details'    => 'array',
        'face_match_distance' => 'float',
        // receives_pension is stored as Oo/Hindi string in form — keep as string
        // 'receives_pension' => 'boolean',
    ];

    // Relationships
    public function barangay()
    {
        return $this->belongsTo(Barangay::class, 'barangay_id');
    }

    public function sitioZone()
    {
        return $this->belongsTo(SitioZone::class, 'sitio_zone_id');
    }

    public function illnesses()
    {
        return $this->hasMany(SeniorIllness::class);
    }

    public function assistances()
    {
        return $this->hasMany(SeniorAssistance::class);
    }

    public function documents()
    {
        return $this->hasMany(SeniorDocument::class);
    }

    /**
     * Storage path of the senior's profile photo: the selfie / 1x1 ID picture
     * captured at registration (or a later "Profile Photo" upload).
     */
    public static function profilePhotoPath(?int $seniorId): ?string
    {
        if (!$seniorId) {
            return null;
        }

        return \Illuminate\Support\Facades\DB::table('senior_documents')
            ->where('senior_id', $seniorId)
            ->whereIn('doc_type', ['Profile Photo', 'ID Photo'])
            ->orderByRaw("CASE WHEN doc_type = 'Profile Photo' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->value('file_path');
    }

    public function serviceApplications()
{
    return $this->hasMany(ServiceApplication::class);
}

    public function statusLogs()
    {
        return $this->hasMany(SeniorStatusLog::class)->orderByDesc('created_at');
    }

    public function archiveRequests()
    {
        return $this->hasMany(SeniorArchiveRequest::class)->orderByDesc('created_at');
    }

    public function healthUpdates()
    {
        return $this->hasMany(SeniorHealthUpdate::class)->orderByDesc('year')->orderByDesc('quarter');
    }

    public function healthProfile()
    {
        return $this->hasOne(SeniorHealthProfile::class);
    }

    public function birthdayIncentives()
    {
        return $this->hasMany(SeniorBirthdayIncentive::class);
    }

    public function accountClaims()
    {
        return $this->hasMany(SeniorAccountClaim::class);
    }
}
