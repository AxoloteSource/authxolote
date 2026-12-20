<?php

namespace App\Delivery;

use App\Contracts\OtpSender;
use App\Enums\OtpChannel;
use App\Enums\OtpConfigurationIssue;
use App\Enums\OtpPurpose;
use App\Exceptions\Otp\OtpConfigurationException;
use App\Exceptions\Otp\OtpException;
use App\Services\OtpMessage;
use AxoloteSource\MessagesSdk\AxMessages;
use AxoloteSource\MessagesSdk\Clases\AxMessagesBase;
use AxoloteSource\MessagesSdk\DTO\Message;
use Throwable;

class MessagesOtpSender implements OtpSender
{
    public function __construct(protected OtpMessage $otpMessage) {}

    public function send(
        OtpChannel $channel,
        string $destination,
        string $code,
        OtpPurpose $purpose,
        ?string $logoUrl = null,
    ): ?string {
        $this->ensureDeliveryIsConfigured($channel, $purpose);

        try {
            return match (true) {
                $channel->isWhatsapp() => $this->sendWhatsapp($destination, $code),
                $channel->isSms() => $this->sendSms($destination, $code, $purpose),
                default => $this->sendEmail($destination, $code, $purpose, $logoUrl),
            };
        } catch (OtpException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw OtpException::deliveryFailed($e->getMessage());
        }
    }

    private function sendEmail(
        string $destination,
        string $code,
        OtpPurpose $purpose,
        ?string $logoUrl,
    ): string {
        $client = AxMessages::email();

        $payload = $this->otpMessage->emailPayload($purpose, $code, $logoUrl) + [
            'to' => $destination,
        ];

        return $this->providerId($client, $client->template($payload));
    }

    private function sendWhatsapp(string $destination, string $code): string
    {
        $client = AxMessages::whatsapp();
        $payload = $this->otpMessage->whatsappPayload($code);

        return $this->providerId(
            $client,
            $client->template(
                $this->otpMessage->normalizePhone($destination),
                $payload['template_name'],
                $payload['params'],
            ),
        );
    }

    private function sendSms(string $destination, string $code, OtpPurpose $purpose): string
    {
        $client = AxMessages::sms();

        return $this->providerId(
            $client,
            $client->send(
                $this->otpMessage->normalizePhone($destination),
                $this->otpMessage->smsMessage($purpose, $code),
            ),
        );
    }

    private function providerId(AxMessagesBase $client, ?Message $message): string
    {
        if ($message === null) {
            $error = $client->getError();

            throw OtpException::deliveryFailed((string) ($error['message'] ?? __('Unknown delivery error.')));
        }

        return (string) $message->id;
    }

    private function ensureDeliveryIsConfigured(OtpChannel $channel, OtpPurpose $purpose): void
    {
        if (config('axMessages.disabled')) {
            throw new OtpConfigurationException(OtpConfigurationIssue::MessagesDisabled);
        }

        $url = trim((string) config('axMessages.url'));

        if ($url === '' || $url === 'https://api.ejemplo.com') {
            throw new OtpConfigurationException(OtpConfigurationIssue::MessagesUrlMissing);
        }

        if (trim((string) config('axMessages.token')) === '') {
            throw new OtpConfigurationException(OtpConfigurationIssue::MessagesTokenMissing);
        }

        if ($channel->isWhatsapp() && trim((string) config('otp.whatsapp.template')) === '') {
            throw new OtpConfigurationException(OtpConfigurationIssue::MessagesWhatsappTemplateMissing);
        }

        if ($channel->isSms() && trim($this->otpMessage->smsTemplate($purpose)) === '') {
            throw new OtpConfigurationException(OtpConfigurationIssue::MessagesSmsMessageMissing);
        }

        if ($channel->isEmail() && trim($this->otpMessage->emailTemplate($purpose)) === '') {
            throw new OtpConfigurationException(OtpConfigurationIssue::MessagesEmailTemplateMissing);
        }
    }
}
