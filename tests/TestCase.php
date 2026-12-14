<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests must never touch real uploads, on either disk: moving "old uploads" reads the public
        // disk and deletes from it, so both have to be fake here.
        \Illuminate\Support\Facades\Storage::fake(\App\Services\SeniorFiles::DISK);
        \Illuminate\Support\Facades\Storage::fake('public');
    }

    /**
     * Services live only in the database: builds the service tables on the test connection and fills
     * them like the migrations do (classifications, the Provincial, Municipal and ECAP incentives with
     * their brackets, ID Replacement).
     */
    protected function seedServiceSetup(): void
    {
        foreach ([
            '2026_11_30_000001_create_osca_services_tables.php',
            '2026_12_03_000001_add_category_and_form_to_osca_services.php',
            '2026_12_04_000001_create_service_classifications_and_incentive_services.php',
            '2026_12_05_000001_add_age_groups_and_claim_frequency_to_services.php',
            '2026_12_23_000001_add_accepted_ids_to_osca_service_requirements.php',
            '2026_12_27_000001_add_processing_time_to_services.php',
            '2026_12_29_000001_rename_cash_incentives_to_financial_incentives.php',
        ] as $file) {
            (require database_path('migrations/' . $file))->up();
        }
        \App\Services\ServiceCatalog::flush();
    }
}
