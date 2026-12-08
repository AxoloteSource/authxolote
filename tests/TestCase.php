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
        $this->artisan('migrate:fresh');
        $this->artisan('db:seed');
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
