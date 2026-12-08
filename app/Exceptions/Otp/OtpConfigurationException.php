<?php

namespace App\Exceptions\Otp;

use App\Enums\OtpConfigurationIssue;

class OtpConfigurationException extends OtpException
{
    public function __construct(public readonly OtpConfigurationIssue $issue)
    {
        parent::__construct($issue->message());
    }

    public function issueCode(): string
    {
        return $this->issue->value;
    }
}
