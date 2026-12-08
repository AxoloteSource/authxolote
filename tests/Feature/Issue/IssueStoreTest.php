<?php

namespace Tests\Feature\Issue;

use App\Data\Issue\IssueStoreData;
use App\Enums\IssueSeverity;
use App\Enums\IssueType;
use App\Enums\OtpConfigurationIssue;
use App\Exceptions\Otp\OtpConfigurationException;
use App\Logics\Issue\IssueStoreLogic;
use App\Models\Issue;
use Tests\TestCase;

class IssueStoreTest extends TestCase
{
    public function test_it_creates_a_configuration_issue_with_a_masked_destination(): void
    {
        $this->store(OtpConfigurationIssue::MessagesUrlMissing, [
            'channel' => 'email',
            'purpose' => 'login',
            'driver' => 'messages',
            'destination' => 'jane.doe@example.com',
        ]);

        $issue = Issue::query()->firstOrFail();

        $this->assertSame(OtpConfigurationIssue::MessagesUrlMissing->value, $issue->code);
        $this->assertSame(IssueType::Configuration, $issue->type);
        $this->assertSame(IssueSeverity::Error, $issue->severity);
        $this->assertSame(1, $issue->occurrences);
        $this->assertNotNull($issue->first_seen_at);
        $this->assertNotNull($issue->last_seen_at);
        $this->assertSame('j***@example.com', $issue->context['destination']);
    }

    public function test_it_groups_the_same_issue_by_fingerprint(): void
    {
        $this->store(OtpConfigurationIssue::MessagesUrlMissing);
        $this->store(OtpConfigurationIssue::MessagesUrlMissing);

        $this->assertSame(1, Issue::query()->count());

        $issue = Issue::query()->firstOrFail();

        $this->assertSame(2, $issue->occurrences);
    }

    public function test_it_updates_the_context_and_last_seen_at_of_an_existing_issue(): void
    {
        $this->store(OtpConfigurationIssue::MessagesUrlMissing, [
            'destination' => 'first@example.com',
        ]);

        $issue = Issue::query()->firstOrFail();
        $firstSeenAt = $issue->first_seen_at;

        $this->travel(5)->minutes();

        $this->store(OtpConfigurationIssue::MessagesUrlMissing, [
            'destination' => 'second@example.com',
        ]);

        $issue->refresh();

        $this->assertSame(2, $issue->occurrences);
        $this->assertSame('s***@example.com', $issue->context['destination']);
        $this->assertTrue($issue->last_seen_at->greaterThan($firstSeenAt));
    }

    public function test_the_fingerprint_ignores_the_translated_message(): void
    {
        $this->storeData(new IssueStoreData(
            code: OtpConfigurationIssue::MessagesUrlMissing->value,
            type: IssueType::Configuration->value,
            severity: IssueSeverity::Error->value,
            message: 'First message',
            context: [],
            exception: OtpConfigurationException::class,
        ));

        $this->storeData(new IssueStoreData(
            code: OtpConfigurationIssue::MessagesUrlMissing->value,
            type: IssueType::Configuration->value,
            severity: IssueSeverity::Error->value,
            message: 'Second message',
            context: [],
            exception: OtpConfigurationException::class,
        ));

        $this->assertSame(1, Issue::query()->count());
        $this->assertSame(2, Issue::query()->firstOrFail()->occurrences);
    }

    public function test_it_keeps_different_codes_as_separate_issues(): void
    {
        $this->store(OtpConfigurationIssue::MessagesUrlMissing);
        $this->store(OtpConfigurationIssue::MessagesTokenMissing);

        $this->assertSame(2, Issue::query()->count());
    }

    public function test_it_masks_phone_destinations(): void
    {
        $this->store(OtpConfigurationIssue::MessagesWhatsappTemplateMissing, [
            'destination' => '+5213121234567',
        ]);

        $issue = Issue::query()->firstOrFail();

        $this->assertSame('+*********4567', $issue->context['destination']);
        $this->assertStringNotContainsString('5213121234567', json_encode($issue->context));
    }

    public function test_it_truncates_the_trace(): void
    {
        $this->storeData(new IssueStoreData(
            code: OtpConfigurationIssue::MessagesUrlMissing->value,
            type: IssueType::Configuration->value,
            severity: IssueSeverity::Error->value,
            message: 'Trace test',
            context: [],
            exception: OtpConfigurationException::class,
            trace: str_repeat('a', 9000),
        ));

        $this->assertSame(8192, strlen(Issue::query()->firstOrFail()->trace));
    }

    public function test_it_never_stores_the_otp_code_or_the_token(): void
    {
        $this->store(OtpConfigurationIssue::MessagesUrlMissing, [
            'destination' => 'jane.doe@example.com',
            'token_configured' => true,
        ]);

        $context = json_encode(Issue::query()->firstOrFail()->context);

        $this->assertStringNotContainsString('483921', $context);
        $this->assertStringNotContainsString('secret-token', $context);
        $this->assertArrayNotHasKey('code', Issue::query()->firstOrFail()->context);
    }

    private function store(
        OtpConfigurationIssue $issue,
        array $context = [],
    ): void {
        $exception = new OtpConfigurationException($issue);

        $this->storeData(IssueStoreData::fromConfigurationException($exception, $context));
    }

    private function storeData(IssueStoreData $data): void
    {
        app(IssueStoreLogic::class)->run($data);
    }
}
