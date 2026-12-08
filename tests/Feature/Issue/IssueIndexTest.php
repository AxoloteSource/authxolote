<?php

namespace Tests\Feature\Issue;

use App\Enums\IssueSeverity;
use App\Enums\IssueType;
use App\Enums\OtpConfigurationIssue;
use App\Enums\RoleEnum;
use App\Models\Issue;
use Illuminate\Auth\AuthenticationException;
use Tests\TestCase;

class IssueIndexTest extends TestCase
{
    public function test_it_returns_paginated_issues(): void
    {
        $this->loginRoot();

        Issue::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/issues');

        $response->assertStatus(206);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'code',
                    'type',
                    'severity',
                    'message',
                    'occurrences',
                    'first_seen_at',
                    'last_seen_at',
                    'context',
                    'created_at',
                ],
            ],
            'current_page',
            'columns',
        ]);
    }

    public function test_it_orders_by_last_seen_at_descending_by_default(): void
    {
        $this->loginRoot();

        $older = Issue::factory()->create(['last_seen_at' => now()->subHour()]);
        $newer = Issue::factory()->create(['last_seen_at' => now()]);

        $response = $this->getJson('/api/v1/issues');

        $response->assertStatus(206);
        $this->assertSame($newer->id, $response->json('data.0.id'));
        $this->assertSame($older->id, $response->json('data.1.id'));
    }

    public function test_it_can_be_ordered_by_occurrences(): void
    {
        $this->loginRoot();

        $less = Issue::factory()->create(['occurrences' => 1]);
        $more = Issue::factory()->create(['occurrences' => 10]);

        $response = $this->getJson('/api/v1/issues?order_by=occurrences&order=desc');

        $response->assertStatus(206);
        $this->assertSame($more->id, $response->json('data.0.id'));
        $this->assertSame($less->id, $response->json('data.1.id'));
    }

    public function test_it_filters_issues_by_code_type_and_severity(): void
    {
        $this->loginRoot();

        $configuration = Issue::factory()->create([
            'code' => OtpConfigurationIssue::MessagesUrlMissing->value,
            'type' => IssueType::Configuration->value,
            'severity' => IssueSeverity::Error->value,
        ]);
        Issue::factory()->create([
            'code' => OtpConfigurationIssue::MessagesTokenMissing->value,
            'type' => IssueType::Configuration->value,
            'severity' => IssueSeverity::Error->value,
        ]);

        $filters = [
            ['property' => 'code', 'value' => $configuration->code, 'operator' => '='],
            ['property' => 'type', 'value' => 'configuration', 'operator' => '='],
            ['property' => 'severity', 'value' => 'error', 'operator' => '='],
        ];

        $query = http_build_query(['filters' => $filters]);

        $response = $this->getJson("/api/v1/issues?{$query}");

        $response->assertStatus(206);
        $response->assertJsonCount(1, 'data');
        $this->assertSame($configuration->id, $response->json('data.0.id'));
    }

    public function test_it_rejects_filters_on_disallowed_properties(): void
    {
        $this->loginRoot();

        $query = http_build_query([
            'filters' => [
                ['property' => 'trace', 'value' => 'secret', 'operator' => '='],
            ],
        ]);

        $response = $this->getJson("/api/v1/issues?{$query}");

        $response->assertStatus(422)
            ->assertJsonPath('message', __('The filter property ":property" is not allowed.', ['property' => 'trace']))
            ->assertJsonPath('data', null);
    }

    public function test_it_searches_by_code_and_message(): void
    {
        $this->loginRoot();

        $byCode = Issue::factory()->create([
            'code' => OtpConfigurationIssue::MessagesUrlMissing->value,
            'message' => 'Something unrelated',
        ]);
        $byMessage = Issue::factory()->create([
            'code' => OtpConfigurationIssue::MessagesTokenMissing->value,
            'message' => 'The template is missing',
        ]);

        $codeResponse = $this->getJson('/api/v1/issues?search=url_missing');
        $messageResponse = $this->getJson('/api/v1/issues?search=template');

        $codeResponse->assertStatus(206);
        $codeResponse->assertJsonCount(1, 'data');
        $this->assertSame($byCode->id, $codeResponse->json('data.0.id'));

        $messageResponse->assertStatus(206);
        $messageResponse->assertJsonCount(1, 'data');
        $this->assertSame($byMessage->id, $messageResponse->json('data.0.id'));
    }

    public function test_admin_with_permission_can_list_issues(): void
    {
        $admin = $this->loginAdmin();
        $admin->attachAction('auth.issues.index');

        $this->getJson('/api/v1/issues')->assertStatus(206);
    }

    public function test_user_without_permission_cannot_list_issues(): void
    {
        $this->createUser(RoleEnum::Messages);

        $this->getJson('/api/v1/issues')->assertStatus(403);
    }

    public function test_it_requires_authentication(): void
    {
        $this->withoutExceptionHandling();

        $this->expectException(AuthenticationException::class);

        $this->getJson('/api/v1/issues');
    }
}
