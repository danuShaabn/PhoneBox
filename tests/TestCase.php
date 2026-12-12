<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Plasă de siguranță: testele golesc baza de date (RefreshDatabase), deci au voie
     * să ruleze doar pe SQLite în memorie, niciodată pe MySQL-ul cu date reale.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        if (config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:') {
            throw new RuntimeException('Testele rulează doar pe SQLite în memorie, ca să nu șteargă baza de date reală.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // testele nu au nevoie de fișierele compilate de Vite (npm run build)
        $this->withoutVite();

        // testele verifică mesajele în română (altfel limba s-ar alege după Accept-Language)
        $this->withHeader('Accept-Language', 'ro');
    }
}
