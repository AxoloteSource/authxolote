<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OTP Delivery
    |--------------------------------------------------------------------------
    |
    | The OTP delivery driver decides how challenges are handed to the external
    | Messages service. Use "messages" in production and "fake" locally or in
    | tests to only record the generated codes.
    |
    */

    'delivery_driver' => env('OTP_DELIVERY_DRIVER', 'messages'),

    /*
    |--------------------------------------------------------------------------
    | Email Delivery
    |--------------------------------------------------------------------------
    |
    | Templates must exist in the Messages service. The reset template is used
    | for password_reset challenges; every other purpose uses the default.
    |
    */

    'email' => [
        'template' => env('OTP_EMAIL_TEMPLATE', 'verify_email'),
        'password_reset_template' => env('OTP_EMAIL_TEMPLATE_PASSWORD_RESET', 'forgot_password'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Delivery
    |--------------------------------------------------------------------------
    |
    | WhatsApp only accepts pre-approved templates. The template must be
    | synchronized in the Messages service before enabling this channel.
    |
    */

    'whatsapp' => [
        'template' => env('OTP_WHATSAPP_TEMPLATE', 'verify_email'),
    ],

];
