<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // testele nu au nevoie de fișierele compilate de Vite (npm run build)
        $this->withoutVite();

        // testele verifică mesajele în română (altfel limba s-ar alege după Accept-Language)
        $this->withHeader('Accept-Language', 'ro');
    }
}
