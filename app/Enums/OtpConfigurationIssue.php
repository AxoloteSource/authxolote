<?php

namespace App\Enums;

enum OtpConfigurationIssue: string
{
    case MessagesUrlMissing = 'messages.url_missing';
    case MessagesTokenMissing = 'messages.token_missing';
    case MessagesDisabled = 'messages.disabled';
    case MessagesWhatsappTemplateMissing = 'messages.whatsapp_template_missing';
    case MessagesEmailTemplateMissing = 'messages.email_template_missing';
    case MessagesSmsMessageMissing = 'messages.sms_message_missing';

    public function message(): string
    {
        return match ($this) {
            self::MessagesUrlMissing => __('The messages service is not configured: :detail', [
                'detail' => 'AXMESSAGES_URL is missing',
            ]),
            self::MessagesTokenMissing => __('The messages service is not configured: :detail', [
                'detail' => 'AXMESSAGES_TOKEN is missing',
            ]),
            self::MessagesDisabled => __('The messages service is not configured: :detail', [
                'detail' => 'AXMESSAGES_DISABLED is enabled',
            ]),
            self::MessagesWhatsappTemplateMissing => __('The :channel OTP channel is not configured.', [
                'channel' => OtpChannel::Whatsapp->value,
            ]),
            self::MessagesEmailTemplateMissing => __('The :channel OTP channel is not configured.', [
                'channel' => OtpChannel::Email->value,
            ]),
            self::MessagesSmsMessageMissing => __('The :channel OTP channel is not configured.', [
                'channel' => OtpChannel::Sms->value,
            ]),
        };
    }
}
