<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ValidatePassportKeysCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'passport:keys:validate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Validate that Laravel Passport signing keys exist and form a matching RSA key pair';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        [$privateKey, $publicKey, $source, $error] = $this->resolveKeys();

        if ($error !== null) {
            $this->error($error);

            return self::FAILURE;
        }

        $privateResource = @openssl_pkey_get_private($privateKey);
        if ($privateResource === false) {
            $this->error("Passport private key ({$source}) is invalid or could not be parsed.");

            return self::FAILURE;
        }

        $publicResource = @openssl_pkey_get_public($publicKey);
        if ($publicResource === false) {
            $this->error("Passport public key ({$source}) is invalid or could not be parsed.");

            return self::FAILURE;
        }

        $privateDetails = openssl_pkey_get_details($privateResource);
        $publicDetails = openssl_pkey_get_details($publicResource);

        $derivedPublic = $privateDetails['key'] ?? null;
        $configuredPublic = $publicDetails['key'] ?? null;

        if (! is_string($derivedPublic) || ! is_string($configuredPublic) || ! hash_equals($derivedPublic, $configuredPublic)) {
            $this->error("Passport public key ({$source}) does not match the private key.");

            return self::FAILURE;
        }

        $fingerprint = hash('sha256', $configuredPublic);
        $this->info("Passport keys are valid ({$source}). Public key SHA-256: {$fingerprint}");

        return self::SUCCESS;
    }

    /**
     * Resolve Passport keys from configuration (env) or storage files.
     *
     * @return array{0: string, 1: string, 2: string, 3: string|null}
     */
    private function resolveKeys(): array
    {
        $envPrivate = $this->normalizePem((string) config('passport.private_key', ''));
        $envPublic = $this->normalizePem((string) config('passport.public_key', ''));

        $hasEnvPrivate = $envPrivate !== '';
        $hasEnvPublic = $envPublic !== '';

        if ($hasEnvPrivate || $hasEnvPublic) {
            if (! $hasEnvPrivate || ! $hasEnvPublic) {
                return ['', '', 'env', 'Both PASSPORT_PRIVATE_KEY and PASSPORT_PUBLIC_KEY must be configured together.'];
            }

            return [$envPrivate, $envPublic, 'env', null];
        }

        $privatePath = storage_path('oauth-private.key');
        $publicPath = storage_path('oauth-public.key');

        $hasFilePrivate = is_file($privatePath);
        $hasFilePublic = is_file($publicPath);

        if (! $hasFilePrivate && ! $hasFilePublic) {
            return [
                '',
                '',
                'storage',
                'Passport signing keys are missing. Configure PASSPORT_PRIVATE_KEY and PASSPORT_PUBLIC_KEY or mount persistent storage/oauth-private.key and storage/oauth-public.key.',
            ];
        }

        if (! $hasFilePrivate || ! $hasFilePublic) {
            return [
                '',
                '',
                'storage',
                'Incomplete Passport key files in storage/: both oauth-private.key and oauth-public.key must exist.',
            ];
        }

        return [
            (string) file_get_contents($privatePath),
            (string) file_get_contents($publicPath),
            'storage',
            null,
        ];
    }

    private function normalizePem(string $value): string
    {
        return trim(str_replace('\n', "\n", $value));
    }
}
