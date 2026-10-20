<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UploadErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_oversized_inertia_upload_returns_the_portal_error_page(): void
    {
        $response = $this->call('POST', '/admin/branding', [], [], [], [
            'CONTENT_LENGTH' => (string) (9 * 1024 * 1024),
            'HTTP_HOST' => 'acadex.test',
            'HTTP_REFERER' => 'http://acadex.test/admin/branding',
            'HTTP_X_INERTIA' => 'true',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
            'HTTP_ACCEPT' => 'text/html, application/xhtml+xml',
        ]);

        $response->assertStatus(413)->assertHeader('X-Inertia', 'true')->assertJsonPath('component', 'errors/status')
            ->assertJsonPath('props.status', 413)
            ->assertJsonPath('props.returnUrl', 'http://acadex.test/admin/branding');
    }
}
