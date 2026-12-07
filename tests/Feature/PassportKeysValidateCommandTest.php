<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\TestCase;

class PassportKeysValidateCommandTest extends TestCase
{
    private string $privateKeyPath;

    private string $publicKeyPath;

    private ?string $originalPrivateKey = null;

    private ?string $originalPublicKey = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->privateKeyPath = storage_path('oauth-private.key');
        $this->publicKeyPath = storage_path('oauth-public.key');

        if (is_file($this->privateKeyPath)) {
            $this->originalPrivateKey = (string) file_get_contents($this->privateKeyPath);
            @unlink($this->privateKeyPath);
        }

        if (is_file($this->publicKeyPath)) {
            $this->originalPublicKey = (string) file_get_contents($this->publicKeyPath);
            @unlink($this->publicKeyPath);
        }

        config(['passport.private_key' => null, 'passport.public_key' => null]);
    }

    protected function tearDown(): void
    {
        @unlink($this->privateKeyPath);
        @unlink($this->publicKeyPath);

        if ($this->originalPrivateKey !== null) {
            file_put_contents($this->privateKeyPath, $this->originalPrivateKey);
        }

        if ($this->originalPublicKey !== null) {
            file_put_contents($this->publicKeyPath, $this->originalPublicKey);
        }

        parent::tearDown();
    }

    public function test_fails_when_no_keys_exist(): void
    {
        $this->artisan('passport:keys:validate')
            ->expectsOutputToContain('Passport signing keys are missing.')
            ->assertExitCode(1);
    }

    public function test_fails_when_only_one_env_key_is_configured(): void
    {
        [$privatePem] = $this->generateRsaKeyPair();

        config(['passport.private_key' => $privatePem, 'passport.public_key' => null]);

        $this->artisan('passport:keys:validate')
            ->expectsOutputToContain('Both PASSPORT_PRIVATE_KEY and PASSPORT_PUBLIC_KEY must be configured together.')
            ->assertExitCode(1);
    }

    public function test_fails_when_public_key_does_not_match_private_key(): void
    {
        [$privatePem] = $this->generateRsaKeyPair();
        [, $otherPublicPem] = $this->generateRsaKeyPair();

        config([
            'passport.private_key' => $privatePem,
            'passport.public_key' => $otherPublicPem,
        ]);

        $this->artisan('passport:keys:validate')
            ->expectsOutputToContain('does not match the private key')
            ->assertExitCode(1);
    }

    public function test_succeeds_with_matching_env_keys_including_escaped_newlines(): void
    {
        [$privatePem, $publicPem] = $this->generateRsaKeyPair();

        config([
            'passport.private_key' => str_replace("\n", '\n', $privatePem),
            'passport.public_key' => str_replace("\n", '\n', $publicPem),
        ]);

        $this->artisan('passport:keys:validate')
            ->expectsOutputToContain('Passport keys are valid (env).')
            ->assertExitCode(0);
    }

    public function test_succeeds_with_matching_storage_files(): void
    {
        [$privatePem, $publicPem] = $this->generateRsaKeyPair();

        file_put_contents($this->privateKeyPath, $privatePem);
        file_put_contents($this->publicKeyPath, $publicPem);

        $this->artisan('passport:keys:validate')
            ->expectsOutputToContain('Passport keys are valid (storage).')
            ->assertExitCode(0);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function generateRsaKeyPair(): array
    {
        putenv('RANDFILE='.sys_get_temp_dir().'/.rnd_phpunit');

        $resource = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        $this->assertNotFalse($resource);

        openssl_pkey_export($resource, $privatePem);
        $details = openssl_pkey_get_details($resource);
        $this->assertIsArray($details);

        return [$privatePem, $details['key']];
    }
}
