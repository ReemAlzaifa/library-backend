<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use RuntimeException;
use Tests\TestCase;

class SeederGuardTest extends TestCase
{
    public function test_seeders_are_blocked_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Database seeders must not run in production.');

        (new DatabaseSeeder)->run();
    }
}