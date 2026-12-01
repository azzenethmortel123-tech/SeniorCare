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
}
