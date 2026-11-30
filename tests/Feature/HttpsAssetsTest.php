<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Regression test for the 2026-11-30 live bug: the login page rendered
 * completely unstyled because Laravel, behind Render's TLS-terminating
 * proxy, saw plain HTTP requests and emitted http:// asset URLs, which
 * browsers block as mixed content on the https:// page.
 */
class HttpsAssetsTest extends TestCase
{
    public function test_login_page_uses_https_asset_urls_behind_proxy(): void
    {
        $response = $this->get('/login', ['X-Forwarded-Proto' => 'https']);

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('/css/app.css', $content);
        $this->assertStringNotContainsString('http://', $content);
    }

    public function test_csp_allows_google_fonts(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('https://fonts.googleapis.com', $csp);
        $this->assertStringContainsString('https://fonts.gstatic.com', $csp);
    }
}
