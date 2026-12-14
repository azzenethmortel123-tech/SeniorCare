<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Data for the OSCA Head's service setup pop-ups: classifications > sub-classes > services (with what the edit form needs). */
class ServiceSetupView
{
    public static function build(): array
    {
        $ready = ServiceCatalog::classesReady();
        $classes = ServiceCatalog::classifications(true);
        $services = collect();
        if (ServiceCatalog::ready()) {
            $rows = DB::table('osca_services')->orderBy('title')->get();
            $requirements = DB::table('osca_service_requirements')->whereIn('service_id', $rows->pluck('id'))
                ->orderBy('sort_order')->orderBy('id')->get()->groupBy('service_id');
            $tiers = Schema::hasTable('osca_service_tiers')
                ? DB::table('osca_service_tiers')->whereIn('service_id', $rows->pluck('id'))->orderBy('age_from')->get()->groupBy('service_id')
                : collect();
            $options = collect(RequirementDocuments::requirementOptions())->flatten()->all();
            $services = $rows->map(function ($row) use ($requirements, $tiers, $options) {
                $isIncentive = ($row->service_type ?? 'standard') === ServiceCatalog::TYPE_AGE_INCENTIVE;
                $tierRows = collect($tiers->get($row->id, []))->map(fn ($tier) => [
                    'age_from' => (int) $tier->age_from,
                    'age_to' => isset($tier->age_to) && $tier->age_to !== null ? (int) $tier->age_to : null,
                    'amount' => (float) $tier->amount,
                ])->values()->all();
                $rule = $row->age_rule ?? ($isIncentive ? (($row->exact_ages ?? false) ? 'specific' : 'brackets') : 'all');
                // Rows saved before age groups had their own last age: rebuild them from the service.
                if (!$tierRows && $rule === 'specific' && filled($row->specific_ages ?? null)) {
                    $tierRows = collect(preg_split('/[\s,;]+/', $row->specific_ages, -1, PREG_SPLIT_NO_EMPTY))->map(fn ($age) => ['age_from' => (int) $age, 'age_to' => null, 'amount' => 0])->all();
                }
                if ($rule === 'range' && count($tierRows) === 1 && $tierRows[0]['age_to'] === null) {
                    $tierRows[0]['age_to'] = $row->age_to ?? $row->until_age ?? null;
                }
                if ($rule === 'range' && !$tierRows && !empty($row->age_from)) {
                    $tierRows = [['age_from' => (int) $row->age_from, 'age_to' => $row->age_to ?? null, 'amount' => 0]];
                }

                return (object) [
                    'id' => (int) $row->id,
                    'subclass_id' => isset($row->subclass_id) ? (int) $row->subclass_id : null,
                    'slug' => ServiceCatalog::slugFor($row),
                    'title' => $row->title,
                    'office' => $row->office ?: 'OSCA Office',
                    'description' => (string) $row->description,
                    'status' => $row->status,
                    'service_type' => $isIncentive ? ServiceCatalog::TYPE_AGE_INCENTIVE : ServiceCatalog::TYPE_STANDARD,
                    'form_name' => filled($row->form_path ?? null) ? ($row->form_name ?: basename($row->form_path)) : null,
                    'age_label' => ServiceCatalog::ageLabel((object) (['age_rule' => $rule, 'groups' => collect($tierRows)->filter(fn ($tier) => $tier['age_to'] !== null)
                        ->map(fn ($tier) => $tier['age_from'] . '-' . $tier['age_to'])->all()] + (array) $row)),
                    'frequency_label' => $isIncentive ? 'Once per age group' : (ServiceCatalog::FREQUENCIES[$row->claim_frequency ?? 'unlimited'] ?? 'No limit'),
                    // What the edit form is filled with.
                    'edit' => [
                        'id' => (int) $row->id,
                        'subclass_id' => isset($row->subclass_id) ? (int) $row->subclass_id : null,
                        'title' => $row->title,
                        'office' => $row->office ?: 'OSCA Office',
                        'description' => (string) $row->description,
                        'service_type' => $isIncentive ? ServiceCatalog::TYPE_AGE_INCENTIVE : ServiceCatalog::TYPE_STANDARD,
                        'source' => $row->source ?? '',
                        'location' => $row->location ?? '',
                        'processing_amount' => !empty($row->processing_hours) ? ($row->processing_hours % 24 === 0 ? $row->processing_hours / 24 : $row->processing_hours) : '',
                        'processing_unit' => !empty($row->processing_hours) && $row->processing_hours % 24 !== 0 ? 'hours' : 'days',
                        'age_rule' => $rule,
                        'specific_ages' => $row->specific_ages ?? '',
                        'flat_amount' => $rule === 'all' && $tierRows ? $tierRows[0]['amount'] : '',
                        'tiers' => in_array($rule, ['specific', 'range', 'brackets'], true) ? $tierRows : [],
                        'claim_frequency' => $row->claim_frequency ?? 'unlimited',
                        'until_age' => $row->until_age ?? '',
                        'yearly_from' => $row->yearly_from ?? '',
                        'yearly_amount' => isset($row->yearly_amount) ? (float) $row->yearly_amount : '',
                        'apply_months_before' => (int) ($row->apply_months_before ?? 0),
                        'requirements' => collect($requirements->get($row->id, []))->map(fn ($req) => [
                            'choice' => in_array($req->label, $options, true) ? $req->label : '__other',
                            'label' => $req->label,
                            'required' => $req->is_required ? '1' : '0',
                            'copy_type' => $req->copy_type ?? 'photocopy',
                            'copies' => (int) ($req->copies ?? 1),
                            // Every ID when nothing was narrowed down.
                            'accepted_ids' => RequirementDocuments::acceptedIdsFrom($req->accepted_ids ?? null) ?? RequirementDocuments::idTypes(),
                        ])->values()->all(),
                    ],
                    'requirements' => collect($requirements->get($row->id, []))->values()->all(),
                    'tiers' => $tierRows,
                ];
            });
        }

        return [
            'ready' => $ready,
            'classes' => $classes,
            'services_by_subclass' => $services->groupBy(fn ($service) => (int) $service->subclass_id)->all(),
            'unsorted' => $services->filter(fn ($service) => !$service->subclass_id || !ServiceCatalog::locate($service->subclass_id)[1])->values(),
            'service_count' => $services->count(),
            'options' => RequirementDocuments::requirementOptions(),
            'suggested' => array_diff_key(ServiceCatalog::SUGGESTED_CLASSIFICATIONS, array_flip(array_column($classes, 'name'))),
            'icons' => ServiceCatalog::ICONS,
        ];
    }
}
