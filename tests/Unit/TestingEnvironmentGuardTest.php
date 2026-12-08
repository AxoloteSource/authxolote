<?php

namespace Tests\Unit;

use RuntimeException;
use Tests\TestCase;

class TestingEnvironmentGuardTest extends TestCase
{
    public function test_it_allows_the_testing_environment(): void
    {
        $this->assertSame('testing', config('app.env'));

        $this->ensureTestingEnvironment();

        $this->addToAssertionCount(1);
    }

    public function test_it_refuses_to_migrate_outside_the_testing_environment(): void
    {
        $originalEnvironment = config('app.env');

        config(['app.env' => 'local']);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Refusing to migrate outside the testing environment.');

            $this->ensureTestingEnvironment();
        } finally {
            config(['app.env' => $originalEnvironment]);
        }
    }
}
