<?php

namespace Modules\Pipeline\Tests\Unit;

use Modules\Pipeline\Services\PageCheck;
use PHPUnit\Framework\TestCase;

class PageCheckTest extends TestCase
{
    public function test_internal_and_odd_urls_are_never_fetched(): void
    {
        foreach (['http://127.0.0.1/admin', 'http://10.0.0.5/', 'http://169.254.169.254/latest/meta-data', 'http://[::1]/', 'file:///etc/passwd', 'ftp://example.org/', 'https://user:pass@example.org/', 'http://example.org:8080/'] as $url) {
            $this->assertNotNull(PageCheck::unsafe($url), $url);
        }
    }

    public function test_name_matching_needs_surname_and_another_name(): void
    {
        $page = PageCheck::normalize('Dr. Adaeze Okonkwo-Bello is a Senior Lecturer');
        $this->assertTrue(PageCheck::nameOnPage('Adaeze Okonkwo-Bello', $page));
        $this->assertFalse(PageCheck::nameOnPage('Chidi Okonkwo-Bello', $page));
        $this->assertTrue(PageCheck::nameOnPage('Adaèze Okonkwo-Bello', $page)); // accents ignored
    }
}
