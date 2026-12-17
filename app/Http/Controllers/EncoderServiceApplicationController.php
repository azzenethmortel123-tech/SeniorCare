<?php

namespace App\Http\Controllers;

/**
 * Service Applications of the OSCA Office itself (Services Offered with office "OSCA Office").
 * These do not pass through the Federation: the Encoder receives, checks the requirements,
 * marks them ready for pickup and records the claim. Same pages and rules as the Federation,
 * limited to these services; the Federation keeps a view-only copy.
 */
class EncoderServiceApplicationController extends FederationPresidentController
{
    protected function handlesOscaOffice(): bool
    {
        return true;
    }

    protected function serviceRoutePrefix(): string
    {
        return 'admin.encoder.service_applications';
    }

    protected function serviceViewData(): array
    {
        return ['layout' => 'admin.encoder.layout'] + parent::serviceViewData();
    }
}
