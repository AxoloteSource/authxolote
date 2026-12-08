<?php

namespace App\Data\Issue;

use App\Enums\IssueSeverity;
use App\Enums\IssueType;
use App\Exceptions\Otp\OtpConfigurationException;
use Spatie\LaravelData\Data;

class IssueStoreData extends Data
{
    public function __construct(
        public string $code,
        public string $type,
        public string $severity,
        public string $message,
        public array $context,
        public ?string $exception = null,
        public ?string $file = null,
        public ?int $line = null,
        public ?string $trace = null,
    ) {}

    public static function fromConfigurationException(
        OtpConfigurationException $exception,
        array $context,
    ): self {
        return new self(
            code: $exception->issueCode(),
            type: IssueType::Configuration->value,
            severity: IssueSeverity::Error->value,
            message: $exception->getMessage(),
            context: $context,
            exception: $exception::class,
            file: $exception->getFile(),
            line: $exception->getLine(),
            trace: $exception->getTraceAsString(),
        );
    }
}
