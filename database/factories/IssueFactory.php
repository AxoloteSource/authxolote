<?php

namespace Database\Factories;

use App\Enums\IssueSeverity;
use App\Enums\IssueType;
use App\Enums\OtpConfigurationIssue;
use App\Exceptions\Otp\OtpConfigurationException;
use App\Models\Issue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Issue>
 */
class IssueFactory extends Factory
{
    protected $model = Issue::class;

    public function definition(): array
    {
        $message = $this->faker->sentence();

        return [
            'fingerprint' => sha1($message.$this->faker->uuid()),
            'code' => OtpConfigurationIssue::MessagesUrlMissing->value,
            'type' => IssueType::Configuration->value,
            'severity' => IssueSeverity::Error->value,
            'message' => $message,
            'context' => [
                'channel' => 'email',
                'purpose' => 'login',
                'driver' => 'messages',
                'destination' => 'j***@example.com',
                'url_configured' => false,
                'token_configured' => true,
                'sdk_disabled' => false,
                'template' => 'verify_email',
            ],
            'exception' => OtpConfigurationException::class,
            'file' => 'app/Delivery/MessagesOtpSender.php',
            'line' => 88,
            'trace' => null,
            'occurrences' => 1,
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ];
    }

    public function withOccurrences(int $occurrences): static
    {
        return $this->state(fn (array $attributes) => [
            'occurrences' => $occurrences,
        ]);
    }
}
