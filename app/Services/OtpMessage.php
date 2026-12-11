<?php

namespace App\Services;

use App\Enums\OtpPurpose;

class OtpMessage
{
    /**
     * Build the email payload expected by the Messages service.
     *
     * @return array{template_name: string, subject: string, cc: null, params: array<int, array{key: string, value: string}>}
     */
    public function emailPayload(OtpPurpose $purpose, string $code, ?string $logoUrl = null): array
    {
        $params = [
            ['key' => 'appName', 'value' => (string) config('app.name')],
            ['key' => 'code', 'value' => $code],
        ];

        if (is_string($logoUrl) && trim($logoUrl) !== '') {
            $params[] = ['key' => 'urlLogo', 'value' => $logoUrl];
        }

        return [
            'template_name' => $this->emailTemplate($purpose),
            'subject' => $this->subject($purpose),
            'cc' => null,
            'params' => $params,
        ];
    }

    /**
     * Build the WhatsApp payload expected by the Messages service.
     *
     * @return array{template_name: string, params: array<int, array{key: string, value: string}>}
     */
    public function whatsappPayload(string $code): array
    {
        return [
            'template_name' => (string) config('otp.whatsapp.template'),
            'params' => [
                ['key' => 'code', 'value' => $code],
            ],
        ];
    }

    public function smsMessage(OtpPurpose $purpose, string $code): string
    {
        return str_replace(':code', $code, $this->smsTemplate($purpose));
    }

    public function smsTemplate(OtpPurpose $purpose): string
    {
        return $purpose === OtpPurpose::PasswordReset
            ? (string) config('otp.sms.password_reset_message')
            : (string) config('otp.sms.message');
    }

    public function subject(OtpPurpose $purpose): string
    {
        return match ($purpose) {
            OtpPurpose::PasswordReset => __('Your password reset code'),
            default => __('Your verification code'),
        };
    }

    /**
     * Normalize a phone destination to the digits-only format expected by WhatsApp.
     */
    public function normalizePhone(string $destination): string
    {
        return preg_replace('/\D/', '', $destination) ?? $destination;
    }

    public function emailTemplate(OtpPurpose $purpose): string
    {
        return $purpose === OtpPurpose::PasswordReset
            ? (string) config('otp.email.password_reset_template')
            : (string) config('otp.email.template');
    }
}
