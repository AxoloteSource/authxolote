<?php

namespace Tests\Feature;

use Tests\TestCase;

class DocsEndpointTest extends TestCase
{
    private string $documentationViewPath;

    private bool $createdDocumentation = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->documentationViewPath = resource_path('views/scribe/index.blade.php');

        if (! file_exists($this->documentationViewPath)) {
            @mkdir(dirname($this->documentationViewPath), 0755, true);
            file_put_contents(
                $this->documentationViewPath,
                '<html><head><title>Authxolote API Documentation</title></head><body>API documentation</body></html>',
            );
            $this->createdDocumentation = true;
        }
    }

    protected function tearDown(): void
    {
        if ($this->createdDocumentation && file_exists($this->documentationViewPath)) {
            unlink($this->documentationViewPath);
            @rmdir(dirname($this->documentationViewPath));
        }

        parent::tearDown();
    }

    public function test_docs_route_serves_the_generated_documentation(): void
    {
        $response = $this->get('/docs');

        $response->assertOk()
            ->assertViewIs('scribe.index');

        $this->assertStringContainsString('Authxolote API Documentation', $response->getContent());
    }

    public function test_docs_route_does_not_require_a_static_documentation_file(): void
    {
        $this->withExceptionHandling();

        $staticPath = public_path('docs/index.html');
        $backup = file_exists($staticPath) ? file_get_contents($staticPath) : null;

        if (file_exists($staticPath)) {
            unlink($staticPath);
        }

        try {
            $this->get('/docs')
                ->assertOk()
                ->assertViewIs('scribe.index');
        } finally {
            if ($backup !== null) {
                @mkdir(dirname($staticPath), 0755, true);
                file_put_contents($staticPath, $backup);
            }
        }
    }
}
