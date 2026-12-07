<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class DockerContextTest extends TestCase
{
    public function test_dockerignore_excludes_passport_keys(): void
    {
        $this->assertContains('storage/*.key', $this->lines('.dockerignore'));
    }

    public function test_dockerfile_fails_when_passport_keys_are_present(): void
    {
        $dockerfile = $this->contents('Dockerfile');

        $this->assertStringContainsString('test ! -e storage/oauth-private.key', $dockerfile);
        $this->assertStringContainsString('test ! -e storage/oauth-public.key', $dockerfile);
    }

    public function test_docker_compose_forwards_otp_messages_environment_variables(): void
    {
        $compose = $this->contents('docker-compose.yml');

        foreach ([
            'OTP_DELIVERY_DRIVER:',
            'AXMESSAGES_URL:',
            'AXMESSAGES_TOKEN:',
            'AXMESSAGES_DEBUG:',
            'AXMESSAGES_DISABLED:',
            'OTP_EMAIL_TEMPLATE:',
            'OTP_EMAIL_TEMPLATE_PASSWORD_RESET:',
            'OTP_WHATSAPP_TEMPLATE:',
        ] as $variable) {
            $this->assertStringContainsString($variable, $compose);
        }

        $this->assertStringNotContainsString('MESSAGES_OTP_ENDPOINT:', $compose);
    }

    public function test_entrypoint_validates_passport_keys_and_skips_generation_in_production(): void
    {
        $entrypoint = $this->contents('entrypoint.sh');

        $this->assertStringContainsString('php artisan passport:keys:validate', $entrypoint);
        $this->assertStringContainsString('${APP_ENV:-production}" != "production"', $entrypoint);
    }

    private function contents(string $file): string
    {
        return (string) file_get_contents($this->path($file));
    }

    /**
     * @return array<int, string>
     */
    private function lines(string $file): array
    {
        return array_map('trim', file($this->path($file), FILE_IGNORE_NEW_LINES) ?: []);
    }

    private function path(string $file): string
    {
        return dirname(__DIR__, 2).DIRECTORY_SEPARATOR.$file;
    }
}
