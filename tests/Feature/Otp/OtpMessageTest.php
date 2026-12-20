<?php

namespace Tests\Feature\Otp;

use App\Enums\OtpPurpose;
use App\Services\OtpMessage;
use Tests\TestCase;

class OtpMessageTest extends TestCase
{
    public function test_email_payload_uses_the_default_template_without_logo(): void
    {
        config([
            'otp.email.template' => 'verify_email',
            'otp.email.password_reset_template' => 'forgot_password',
        ]);

        $payload = app(OtpMessage::class)->emailPayload(OtpPurpose::VerifyEmail, '483921');

        $this->assertSame('verify_email', $payload['template_name']);
        $this->assertSame(__('Your verification code'), $payload['subject']);
        $this->assertArrayHasKey('cc', $payload);
        $this->assertSame([
            ['key' => 'appName', 'value' => (string) config('app.name')],
            ['key' => 'code', 'value' => '483921'],
        ], $payload['params']);
    }

    public function test_email_payload_includes_the_logo_when_provided(): void
    {
        config(['otp.email.template' => 'verify_email']);

        $payload = app(OtpMessage::class)->emailPayload(
            OtpPurpose::Login,
            '483921',
            'https://cdn.test/logo.png',
        );

        $this->assertSame(
            ['key' => 'urlLogo', 'value' => 'https://cdn.test/logo.png'],
            $payload['params'][2],
        );
    }

    public function test_email_payload_ignores_blank_logo_values(): void
    {
        config(['otp.email.template' => 'verify_email']);

        $payload = app(OtpMessage::class)->emailPayload(OtpPurpose::Login, '483921', '   ');

        $this->assertCount(2, $payload['params']);
    }

    public function test_password_reset_uses_the_forgot_password_template(): void
    {
        config([
            'otp.email.template' => 'verify_email',
            'otp.email.password_reset_template' => 'forgot_password',
        ]);

        $payload = app(OtpMessage::class)->emailPayload(OtpPurpose::PasswordReset, '483921');

        $this->assertSame('forgot_password', $payload['template_name']);
        $this->assertSame(__('Your password reset code'), $payload['subject']);
    }

    public function test_whatsapp_payload_uses_the_configured_template_and_code(): void
    {
        config(['otp.whatsapp.template' => 'verify_email']);

        $payload = app(OtpMessage::class)->whatsappPayload('483921');

        $this->assertSame('verify_email', $payload['template_name']);
        $this->assertSame([['key' => 'code', 'value' => '483921']], $payload['params']);
    }

    public function test_sms_message_replaces_the_code_placeholder(): void
    {
        config([
            'otp.sms.message' => 'Your verification code is :code',
            'otp.sms.password_reset_message' => 'Your password reset code is :code',
        ]);

        $this->assertSame(
            'Your verification code is 483921',
            app(OtpMessage::class)->smsMessage(OtpPurpose::Login, '483921'),
        );
    }

    public function test_password_reset_sms_uses_the_configured_message(): void
    {
        config([
            'otp.sms.message' => 'Your verification code is :code',
            'otp.sms.password_reset_message' => 'Your password reset code is :code',
        ]);

        $this->assertSame(
            'Your password reset code is 483921',
            app(OtpMessage::class)->smsMessage(OtpPurpose::PasswordReset, '483921'),
        );
    }

    public function test_sms_template_returns_the_configured_value(): void
    {
        config(['otp.sms.message' => 'Your verification code is :code']);

        $this->assertSame(
            'Your verification code is :code',
            app(OtpMessage::class)->smsTemplate(OtpPurpose::Login),
        );
    }

    public function test_normalize_phone_strips_every_non_digit_character(): void
    {
        $message = app(OtpMessage::class);

        $this->assertSame('5213121234567', $message->normalizePhone('+52 131 2123 4567'));
        $this->assertSame('5213121234567', $message->normalizePhone('+52-131-2123-4567'));
    }
}
