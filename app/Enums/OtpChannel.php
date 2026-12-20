<?php

namespace App\Enums;

enum OtpChannel: string
{
    case Email = 'email';
    case Whatsapp = 'whatsapp';
    case Sms = 'sms';

    public function isEmail(): bool
    {
        return $this === self::Email;
    }

    public function isWhatsapp(): bool
    {
        return $this === self::Whatsapp;
    }

    public function isSms(): bool
    {
        return $this === self::Sms;
    }

    public function isPhone(): bool
    {
        return $this->isWhatsapp() || $this->isSms();
    }
}
