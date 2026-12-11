<?php

namespace App\Jobs;

use App\Contracts\OtpSender;
use App\Data\Issue\IssueStoreData;
use App\Enums\OtpPurpose;
use App\Exceptions\Otp\OtpConfigurationException;
use App\Logics\Issue\IssueStoreLogic;
use App\Models\OtpChallenge;
use App\Models\OtpDelivery;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendOtpJob implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public OtpChallenge $challenge,
        public OtpDelivery $delivery,
        public string $code,
    ) {}

    public function handle(OtpSender $sender, IssueStoreLogic $issueStoreLogic): void
    {
        try {
            $provider = $sender->send(
                $this->delivery->channel,
                $this->delivery->destination,
                $this->code,
                $this->challenge->purpose,
                $this->challenge->logo_url,
            );

            $this->delivery->markAsSent($provider);
        } catch (Throwable $e) {
            $this->delivery->markAsFailed($e->getMessage());

            if ($e instanceof OtpConfigurationException) {
                $this->recordConfigurationIssue($e, $issueStoreLogic);
            }

            throw $e;
        }
    }

    private function recordConfigurationIssue(
        OtpConfigurationException $exception,
        IssueStoreLogic $issueStoreLogic,
    ): void {
        try {
            $issueStoreLogic->run(
                IssueStoreData::fromConfigurationException($exception, $this->issueContext())
            );
        } catch (Throwable $recordingError) {
            Log::warning('Unable to record the OTP configuration issue.', [
                'issue' => $exception->issueCode(),
                'exception' => $recordingError,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function issueContext(): array
    {
        $channel = $this->delivery->channel;
        $purpose = $this->challenge->purpose;
        $url = trim((string) config('axMessages.url'));

        return [
            'channel' => $channel->value,
            'purpose' => $purpose->value,
            'driver' => (string) config('otp.delivery_driver'),
            'delivery_id' => $this->delivery->id,
            'challenge_id' => $this->challenge->id,
            'destination' => $this->delivery->destination,
            'url_configured' => $url !== '' && $url !== 'https://api.ejemplo.com',
            'token_configured' => trim((string) config('axMessages.token')) !== '',
            'sdk_disabled' => (bool) config('axMessages.disabled'),
            'template' => match (true) {
                $channel->isEmail() => (string) config($purpose === OtpPurpose::PasswordReset
                    ? 'otp.email.password_reset_template'
                    : 'otp.email.template'),
                $channel->isSms() => (string) config($purpose === OtpPurpose::PasswordReset
                    ? 'otp.sms.password_reset_message'
                    : 'otp.sms.message'),
                default => (string) config('otp.whatsapp.template'),
            },
        ];
    }
}
