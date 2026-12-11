<?php

namespace Tests\Feature\Otp;

use App\Contracts\OtpSender;
use App\Delivery\FakeOtpSender;
use App\Delivery\MessagesOtpSender;
use App\Enums\OtpChannel;
use App\Enums\OtpConfigurationIssue;
use App\Enums\OtpDeliveryStatus;
use App\Enums\OtpPurpose;
use App\Exceptions\Otp\OtpConfigurationException;
use App\Exceptions\Otp\OtpException;
use App\Jobs\SendOtpJob;
use App\Logics\Issue\IssueStoreLogic;
use App\Models\Issue;
use App\Models\OtpChallenge;
use App\Models\OtpDelivery;
use AxoloteSource\MessagesSdk\AxMessages;
use AxoloteSource\MessagesSdk\Clases\AxMessagesBase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use ReflectionClass;
use RuntimeException;
use Tests\TestCase;

class OtpDeliveryTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        AxMessages::fake(false);
    }

    public function test_fake_otp_sender_is_resolved_in_testing(): void
    {
        $sender = app(OtpSender::class);

        $this->assertInstanceOf(FakeOtpSender::class, $sender);

        $provider = $sender->send(OtpChannel::Email, 'user@example.com', '123456', OtpPurpose::Login);

        $this->assertEquals('fake', $provider);
        $this->assertCount(1, $sender->sent);
        $this->assertEquals('123456', $sender->sent[0]['code']);
    }

    public function test_send_otp_job_uses_otp_sender_and_marks_delivery_sent(): void
    {
        $challenge = OtpChallenge::factory()->create(['logo_url' => 'https://cdn.test/logo.png']);
        $delivery = OtpDelivery::factory()->create(['otp_challenge_id' => $challenge->id]);
        $sender = new FakeOtpSender;

        $job = new SendOtpJob($challenge, $delivery, '123456');
        $job->handle($sender, app(IssueStoreLogic::class));

        $delivery->refresh();

        $this->assertEquals(OtpDeliveryStatus::Sent, $delivery->status);
        $this->assertNotNull($delivery->sent_at);
        $this->assertEquals('fake', $delivery->provider);
        $this->assertCount(1, $sender->sent);
        $this->assertSame('https://cdn.test/logo.png', $sender->sent[0]['logo_url']);
    }

    public function test_delivery_is_marked_failed_when_sender_fails(): void
    {
        $challenge = OtpChallenge::factory()->create();
        $delivery = OtpDelivery::factory()->create(['otp_challenge_id' => $challenge->id]);

        $sender = new class implements OtpSender
        {
            public function send(OtpChannel $channel, string $destination, string $code, OtpPurpose $purpose, ?string $logoUrl = null): ?string
            {
                throw new RuntimeException('Provider unavailable');
            }
        };

        $job = new SendOtpJob($challenge, $delivery, '123456');

        try {
            $job->handle($sender, app(IssueStoreLogic::class));
            $this->fail('Expected the sender to throw.');
        } catch (RuntimeException) {
            // expected
        }

        $delivery->refresh();

        $this->assertEquals(OtpDeliveryStatus::Failed, $delivery->status);
        $this->assertNotNull($delivery->failed_at);
        $this->assertStringContainsString('Provider unavailable', $delivery->error);
    }

    public function test_send_otp_job_records_configuration_issues(): void
    {
        $challenge = OtpChallenge::factory()->create([
            'channel' => OtpChannel::Email->value,
            'purpose' => OtpPurpose::Login->value,
        ]);
        $delivery = OtpDelivery::factory()->create([
            'otp_challenge_id' => $challenge->id,
            'channel' => OtpChannel::Email->value,
            'destination' => 'jane.doe@example.com',
        ]);

        $sender = new class implements OtpSender
        {
            public function send(OtpChannel $channel, string $destination, string $code, OtpPurpose $purpose, ?string $logoUrl = null): ?string
            {
                throw new OtpConfigurationException(OtpConfigurationIssue::MessagesUrlMissing);
            }
        };

        try {
            (new SendOtpJob($challenge, $delivery, '123456'))
                ->handle($sender, app(IssueStoreLogic::class));
            $this->fail('Expected the sender to throw.');
        } catch (OtpConfigurationException) {
            // expected
        }

        $delivery->refresh();

        $this->assertEquals(OtpDeliveryStatus::Failed, $delivery->status);

        $issue = Issue::query()->firstOrFail();

        $this->assertSame('messages.url_missing', $issue->code);
        $this->assertSame('j***@example.com', $issue->context['destination']);
        $this->assertSame(1, $issue->occurrences);
        $this->assertStringNotContainsString('123456', json_encode($issue->context));
        $this->assertArrayNotHasKey('code', $issue->context);
    }

    public function test_messages_sender_posts_the_expected_email_payload(): void
    {
        $this->configureMessages();

        $factory = $this->fakeMessagesResponse();

        $provider = app(MessagesOtpSender::class)->send(
            OtpChannel::Email,
            'user@example.com',
            '483921',
            OtpPurpose::Login,
            'https://cdn.test/logo.png',
        );

        $this->assertSame('123', $provider);

        $factory->assertSent(function (Request $request) {
            $params = collect($request['params'])->pluck('value', 'key')->all();

            return $request->url() === 'https://messages.test/api/v1/messages/email/send'
                && $request->hasHeader('Authorization', 'Bearer secret-token')
                && $request['template_name'] === 'verify_email'
                && $request['to'] === 'user@example.com'
                && array_key_exists('cc', $request->data())
                && $request['cc'] === null
                && ! array_key_exists('channel', $request->data())
                && ! array_key_exists('message', $request->data())
                && $params['code'] === '483921'
                && $params['appName'] === config('app.name')
                && $params['urlLogo'] === 'https://cdn.test/logo.png';
        });
    }

    public function test_messages_sender_omits_the_logo_when_it_is_not_provided(): void
    {
        $this->configureMessages();

        $factory = $this->fakeMessagesResponse();

        app(MessagesOtpSender::class)->send(
            OtpChannel::Email,
            'user@example.com',
            '483921',
            OtpPurpose::Login,
        );

        $factory->assertSent(function (Request $request) {
            $params = collect($request['params'])->pluck('value', 'key')->all();

            return $params['code'] === '483921'
                && ! array_key_exists('urlLogo', $params);
        });
    }

    public function test_password_reset_uses_the_forgot_password_template(): void
    {
        $this->configureMessages();

        $factory = $this->fakeMessagesResponse();

        app(MessagesOtpSender::class)->send(
            OtpChannel::Email,
            'user@example.com',
            '483921',
            OtpPurpose::PasswordReset,
        );

        $factory->assertSent(fn (Request $request) => $request['template_name'] === 'forgot_password');
    }

    public function test_messages_sender_posts_the_expected_whatsapp_payload(): void
    {
        $this->configureMessages();

        $factory = $this->fakeMessagesResponse();

        $provider = app(MessagesOtpSender::class)->send(
            OtpChannel::Whatsapp,
            '+5213121234567',
            '483921',
            OtpPurpose::Login,
        );

        $this->assertSame('123', $provider);

        $factory->assertSent(function (Request $request) {
            $params = collect($request['params'])->pluck('value', 'key')->all();

            return $request->url() === 'https://messages.test/api/v1/messages/whatsapp/send'
                && $request->hasHeader('Authorization', 'Bearer secret-token')
                && $request['template_name'] === 'verify_email'
                && $request['phone_number'] === '5213121234567'
                && $params['code'] === '483921';
        });
    }

    public function test_messages_sender_posts_the_expected_sms_payload(): void
    {
        $this->configureMessages();

        $factory = $this->fakeMessagesResponse();

        $provider = app(MessagesOtpSender::class)->send(
            OtpChannel::Sms,
            '+5213121234567',
            '483921',
            OtpPurpose::Login,
        );

        $this->assertSame('123', $provider);

        $factory->assertSent(function (Request $request) {
            return $request->url() === 'https://messages.test/api/v1/messages/sms/send'
                && $request->hasHeader('Authorization', 'Bearer secret-token')
                && $request['phone_number'] === '5213121234567'
                && $request['message'] === 'Your verification code is 483921';
        });
    }

    public function test_messages_sender_uses_the_password_reset_sms_message(): void
    {
        $this->configureMessages();

        $factory = $this->fakeMessagesResponse();

        app(MessagesOtpSender::class)->send(
            OtpChannel::Sms,
            '+5213121234567',
            '483921',
            OtpPurpose::PasswordReset,
        );

        $factory->assertSent(
            fn (Request $request) => $request['message'] === 'Your password reset code is 483921'
        );
    }

    public function test_messages_sender_throws_when_the_sdk_rejects_the_delivery(): void
    {
        $this->configureMessages();

        $this->fakeMessagesResponse(422, [
            'status' => 'error',
            'message' => 'Template not found',
            'data' => [],
        ]);

        $this->expectException(OtpException::class);
        $this->expectExceptionMessage('Template not found');

        app(MessagesOtpSender::class)->send(
            OtpChannel::Email,
            'user@example.com',
            '483921',
            OtpPurpose::Login,
        );
    }

    public function test_messages_sender_throws_when_the_url_is_missing(): void
    {
        config([
            'axMessages.url' => '',
            'axMessages.token' => 'secret-token',
        ]);

        $this->assertConfigurationIssue(OtpConfigurationIssue::MessagesUrlMissing);
    }

    public function test_messages_sender_throws_when_the_token_is_missing(): void
    {
        config([
            'axMessages.url' => 'https://messages.test',
            'axMessages.token' => '',
        ]);

        $this->assertConfigurationIssue(OtpConfigurationIssue::MessagesTokenMissing);
    }

    public function test_messages_sender_throws_when_the_sdk_is_disabled(): void
    {
        $this->configureMessages();
        config(['axMessages.disabled' => true]);

        $this->assertConfigurationIssue(OtpConfigurationIssue::MessagesDisabled);
    }

    public function test_messages_sender_throws_when_the_whatsapp_template_is_empty(): void
    {
        $this->configureMessages();
        config(['otp.whatsapp.template' => '']);

        $this->assertConfigurationIssue(
            OtpConfigurationIssue::MessagesWhatsappTemplateMissing,
            OtpChannel::Whatsapp,
            '+5213121234567',
        );
    }

    public function test_messages_sender_throws_when_the_email_template_is_empty(): void
    {
        $this->configureMessages();
        config(['otp.email.template' => '']);

        $this->assertConfigurationIssue(OtpConfigurationIssue::MessagesEmailTemplateMissing);
    }

    public function test_messages_sender_throws_when_the_sms_message_is_empty(): void
    {
        $this->configureMessages();
        config(['otp.sms.message' => '']);

        $this->assertConfigurationIssue(
            OtpConfigurationIssue::MessagesSmsMessageMissing,
            OtpChannel::Sms,
            '+5213121234567',
        );
    }

    public function test_messages_sender_throws_when_the_password_reset_template_is_empty(): void
    {
        $this->configureMessages();
        config(['otp.email.password_reset_template' => '']);

        $this->assertConfigurationIssue(
            OtpConfigurationIssue::MessagesEmailTemplateMissing,
            purpose: OtpPurpose::PasswordReset,
        );
    }

    private function assertConfigurationIssue(
        OtpConfigurationIssue $issue,
        OtpChannel $channel = OtpChannel::Email,
        string $destination = 'user@example.com',
        OtpPurpose $purpose = OtpPurpose::Login,
    ): void {
        try {
            app(MessagesOtpSender::class)->send($channel, $destination, '483921', $purpose);
            $this->fail('Expected the sender to throw a configuration exception.');
        } catch (OtpConfigurationException $exception) {
            $this->assertSame($issue, $exception->issue);
        }
    }

    private function configureMessages(): void
    {
        config([
            'axMessages.url' => 'https://messages.test',
            'axMessages.token' => 'secret-token',
            'axMessages.disabled' => false,
            'otp.email.template' => 'verify_email',
            'otp.email.password_reset_template' => 'forgot_password',
            'otp.whatsapp.template' => 'verify_email',
            'otp.sms.message' => 'Your verification code is :code',
            'otp.sms.password_reset_message' => 'Your password reset code is :code',
        ]);
    }

    private function fakeMessagesResponse(int $status = 200, ?array $body = null): HttpFactory
    {
        $body ??= [
            'status' => 'OK',
            'message' => null,
            'data' => [
                'id' => 123,
                'channel_provider_id' => '9f1b2c34-5d6e-4f70-8a9b-0c1d2e3f4a5b',
                'message_status_id' => 2,
                'created_user_id' => '1',
                'attempts' => 1,
                'updated_at' => '2026-12-07 00:00:00',
                'created_at' => '2026-12-07 00:00:00',
                'message_histories' => [],
            ],
        ];

        $factory = new HttpFactory;
        $factory->fake(['*' => $factory->response($body, $status)]);

        $property = (new ReflectionClass(AxMessagesBase::class))->getProperty('httpClient');
        $property->setAccessible(true);
        $property->setValue(null, $factory);

        return $factory;
    }
}
