<?php

namespace Tests;

use App\Enums\RoleEnum;
use App\Models\User;
use AxoloteSource\Logics\ErrorContainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Mail;
use Laravel\Passport\Passport;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        ErrorContainer::resetErrors();
        Mail::fake();
        $this->withoutExceptionHandling();
    }

    public function loginRoot(): User
    {
        return $this->createUser(RoleEnum::Root);
    }

    /**
     * Migrate a fresh database and seed the baseline records once per process.
     */
    protected function migrateDatabases(): void
    {
        $this->ensureTestingEnvironment();

        $this->artisan('migrate:fresh');
        $this->artisan('db:seed');
    }

    /**
     * Prevent a stale config cache from pointing the test suite at a local
     * database and wiping it with migrate:fresh.
     */
    protected function ensureTestingEnvironment(): void
    {
        if (config('app.env') === 'testing') {
            return;
        }

        throw new RuntimeException(
            'Refusing to migrate outside the testing environment. '.
            'The config cache is probably stale; run `php artisan optimize:clear` before the test suite.'
        );
    }

    public function loginAdmin(): User
    {
        return $this->createUser(RoleEnum::Admin);
    }

    public function createUser(RoleEnum $role): User
    {
        $user = User::factory()->create(['role_id' => $role->value]);
        Passport::actingAs($user);

        return $user;
    }
}
