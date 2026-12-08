<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Las vistas se renderizan sin necesitar `npm run build` ni el servidor de Vite.
        $this->withoutVite();

        // Las factories (UserFactory, CompanyFactory, ServiceFactory) copian imágenes al
        // disco "public". Con un disco falso las pruebas no dejan archivos en storage/app/public.
        Storage::fake('public');
    }
}
