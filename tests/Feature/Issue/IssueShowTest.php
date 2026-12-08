<?php

namespace Tests\Feature\Issue;

use App\Enums\RoleEnum;
use App\Models\Issue;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Str;
use Tests\TestCase;

class IssueShowTest extends TestCase
{
    public function test_it_shows_the_full_issue_detail(): void
    {
        $this->loginRoot();

        $issue = Issue::factory()->create([
            'context' => [
                'channel' => 'email',
                'purpose' => 'login',
                'destination' => 'j***@example.com',
                'url_configured' => false,
            ],
            'file' => 'app/Delivery/MessagesOtpSender.php',
            'line' => 88,
            'trace' => '#0 app/Jobs/SendOtpJob.php(27): ...',
        ]);

        $response = $this->getJson('/api/v1/issues/'.$issue->id);

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $issue->id);
        $response->assertJsonPath('data.code', $issue->code);
        $response->assertJsonPath('data.context', $issue->context);
        $response->assertJsonPath('data.exception', $issue->exception);
        $response->assertJsonPath('data.file', $issue->file);
        $response->assertJsonPath('data.line', 88);
        $response->assertJsonPath('data.trace', $issue->trace);
    }

    public function test_it_returns_not_found_when_the_issue_does_not_exist(): void
    {
        $this->withExceptionHandling();
        $this->loginRoot();

        $response = $this->getJson('/api/v1/issues/'.Str::uuid());

        $response->assertStatus(404)
            ->assertJsonPath('message', 'Not Found');
    }

    public function test_user_without_permission_cannot_show_an_issue(): void
    {
        $this->createUser(RoleEnum::Messages);

        $issue = Issue::factory()->create();

        $this->getJson('/api/v1/issues/'.$issue->id)->assertStatus(403);
    }

    public function test_it_requires_authentication(): void
    {
        $this->withoutExceptionHandling();

        $issue = Issue::factory()->create();

        $this->expectException(AuthenticationException::class);

        $this->getJson('/api/v1/issues/'.$issue->id);
    }
}
