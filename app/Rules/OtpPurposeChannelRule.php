<?php

namespace App\Rules;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class OtpPurposeChannelRule implements ValidationRule
{
    public function __construct(protected ?OtpPurpose $purpose) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $channel = OtpChannel::tryFrom((string) $value);

        if ($this->purpose === null || $channel === null) {
            return;
        }

        if (! $this->purpose->allowsChannel($channel)) {
            $fail(__('The :attribute is not allowed for the :purpose purpose.', [
                'attribute' => $attribute,
                'purpose' => $this->purpose->value,
            ]));
        }
    }
}
