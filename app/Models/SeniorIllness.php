<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeniorIllness extends Model
{
    use HasFactory;

    protected $table = 'senior_illnesses';

    protected $fillable = [
        'senior_id',
        'illness_name',
        'treatment_status',
        'contagious_if_untreated',
        'contagious_note',
    ];

    protected $casts = [
        'contagious_if_untreated' => 'boolean',
    ];

    public function senior()
    {
        return $this->belongsTo(Senior::class);
    }
        public static function standardList(): array
    {
        return [
            'Hypertension'             => 'Hypertension (Mataas na Presyon)',
            'Heart Disease'            => 'Heart Disease (Sakit sa Puso)',
            'Cerebrovascular Disease'  => 'Cerebrovascular Disease (Stroke)',
            'Pulmonary Tuberculosis'   => 'Pulmonary Tuberculosis',
            'Bronchial Asthma'         => 'Bronchial Asthma (Hika)',
            'Diabetes Mellitus'        => 'Diabetes Mellitus',
            'Kidney Disease'           => 'Kidney Disease (Sakit sa Bato)',
            'Peptic Ulcer'             => 'Peptic Ulcer (Sakit sa Sikmura)',
            'Liver Disease'            => 'Liver Disease (Sakit sa Atay)',
            'Arthritis'                => 'Arthritis (Rayuma)',
            'Visual Impairment'        => 'Visual Impairment',
            'Hearing Impairment'       => 'Hearing Impairment',
            'HIV'                      => 'HIV',
        ];
    }

    /**
     * The illness choices shown to a senior: the standard list plus anything else on record.
     *
     * @return array<string, array{label: string, current: ?object}> keyed by illness name
     */
    public static function choicesFor(iterable $recorded): array
    {
        $recorded = collect($recorded)->keyBy(fn ($illness) => mb_strtolower($illness->illness_name));
        $choices = [];
        foreach (self::standardList() as $name => $label) {
            $choices[$name] = ['label' => $label, 'current' => $recorded->pull(mb_strtolower($name))];
        }
        foreach ($recorded as $illness) {
            $choices[$illness->illness_name] = ['label' => $illness->illness_name, 'current' => $illness];
        }

        return $choices;
    }

    public static function contagionAssessment(string $illnessName): array
    {
        $normalizedName = mb_strtolower(trim($illnessName));

        if ($normalizedName === 'pulmonary tuberculosis') {
            return [
                'contagious_if_untreated' => true,
                'contagious_note' => 'Active tuberculosis in the lungs or throat can spread through the air, especially without treatment. A health professional must confirm the diagnosis and precautions.',
            ];
        }

        if ($normalizedName === 'hiv') {
            return [
                'contagious_if_untreated' => true,
                'contagious_note' => 'HIV can be transmitted through specific bodily fluids, not casual contact. Handle confidentially and refer to a qualified health professional.',
            ];
        }

        if ($normalizedName === 'liver disease') {
            return [
                'contagious_if_untreated' => null,
                'contagious_note' => 'Contagiousness depends on the cause; some viral hepatitis is transmissible. Requires assessment by a health professional.',
            ];
        }

        $nonContagiousConditions = [
            'hypertension',
            'heart disease',
            'cerebrovascular disease',
            'bronchial asthma',
            'diabetes mellitus',
            'kidney disease',
            'peptic ulcer',
            'arthritis',
            'visual impairment',
            'hearing impairment',
        ];

        if (in_array($normalizedName, $nonContagiousConditions, true)) {
            return [
                'contagious_if_untreated' => false,
                'contagious_note' => 'Not contagious. Lack of treatment does not make this condition contagious.',
            ];
        }

        return [
            'contagious_if_untreated' => null,
            'contagious_note' => 'Contagiousness is unknown. Requires assessment by a health professional.',
        ];
    }
}
