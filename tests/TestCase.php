<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Las pruebas comprueban los textos en español, el idioma por defecto · Tests check the default Spanish texts
        config(['app.locale' => 'es']);
        $this->app->setLocale('es');
        $this->withHeader('Accept-Language', 'es');
    }
}
