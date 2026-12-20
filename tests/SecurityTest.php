<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SecurityTest extends TestCase
{
    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function hostileHtml(): array
    {
        return [
            'script tag'       => ['<p>a</p><script>alert(1)</script>', ['<script', 'alert(1)']],
            'onerror'          => ['<img src="x" onerror="alert(1)">', ['onerror']],
            'onmouseenter'     => ['<img src="x" onmouseenter="alert(1)">', ['onmouseenter']],
            'onload svg'       => ['<svg onload="alert(1)"></svg>', ['onload', '<svg']],
            'ontoggle'         => ['<details open ontoggle="alert(1)">d</details>', ['ontoggle']],
            'javascript href'  => ['<a href="javascript:alert(1)">x</a>', ['javascript:']],
            'obfuscated js'    => ["<a href=\"java\tscript:alert(1)\">x</a>", ['script:']],
            'data href'        => ['<a href="data:text/html;base64,PHNjcmlwdD4=">x</a>', ['data:']],
            'iframe'           => ['<iframe src="http://evil.example/"></iframe>', ['<iframe']],
            'form'             => ['<form action="http://evil.example/"><input name="p"></form>', ['<form', '<input']],
            'style attribute'  => ['<p style="background:url(javascript:alert(1))">x</p>', ['style=', 'javascript:']],
        ];
    }

    /**
     * @param list<string> $forbidden
     */
    #[DataProvider('hostileHtml')]
    public function test_sanitizer_removes_active_content(string $html, array $forbidden): void
    {
        $clean = HtmlSanitizer::clean($html);
        foreach ($forbidden as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $clean);
        }
    }

    public function test_sanitizer_keeps_ordinary_markup(): void
    {
        $clean = HtmlSanitizer::clean(
            '<p>Hi <b>there</b> <a href="http://ok.example/x" title="t">link</a></p>'
            . '<img src="https://img.example/p.png" alt="pic">'
        );
        $this->assertStringContainsString('<b>there</b>', $clean);
        $this->assertStringContainsString('href="http://ok.example/x"', $clean);
        $this->assertStringContainsString('rel="nofollow"', $clean);
        $this->assertStringContainsString('src="https://img.example/p.png"', $clean);
    }

    public function test_h_escapes_quotes_and_tags(): void
    {
        $this->assertSame('&lt;b&gt;&quot;&#039;&amp;', h('<b>"\'&'));
        $this->assertSame('', h(null));
    }

    #[DataProvider('urls')]
    public function test_safe_url(?string $input, string $expected): void
    {
        $this->assertSame($expected, safe_url($input));
    }

    /**
     * @return array<string, array{?string, string}>
     */
    public static function urls(): array
    {
        return [
            'http'            => ['http://example.org/a?b=1', 'http://example.org/a?b=1'],
            'https upper'     => ['HTTPS://example.org/', 'HTTPS://example.org/'],
            'javascript'      => ['javascript:alert(1)', '#'],
            'tab obfuscation' => ["java\tscript:alert(1)", '#'],
            'leading space'   => [' javascript:alert(1)', '#'],
            'data'            => ['data:text/html,<script>', '#'],
            'scheme relative' => ['//evil.example/', '#'],
            'relative'        => ['/foo', '#'],
            'empty'           => ['', '#'],
            'null'            => [null, '#'],
        ];
    }

    public function test_safe_url_fallback(): void
    {
        $this->assertSame('', safe_url('javascript:alert(1)', ''));
    }

    public function test_opml_clean_entry_keeps_only_known_string_fields(): void
    {
        $clean = Opml::cleanEntry([
            'name'    => 'Alice',
            'website' => 'javascript:alert(1)',
            'feed'    => 'http://alice.example/feed',
            'extra'   => 'dropped',
            'isDown'  => ['nested'],
        ]);

        $this->assertSame('Alice', $clean['name']);
        $this->assertSame('', $clean['website']);
        $this->assertSame('http://alice.example/feed', $clean['feed']);
        $this->assertSame('', $clean['isDown']);
        $this->assertArrayNotHasKey('extra', $clean);
    }

    #[DataProvider('feedUrls')]
    public function test_is_feed_url(mixed $url, bool $expected): void
    {
        $this->assertSame($expected, is_feed_url($url));
    }

    /**
     * @return array<string, array{mixed, bool}>
     */
    public static function feedUrls(): array
    {
        return [
            'http'        => ['http://example.org/feed.xml', true],
            'https'       => ['https://example.org/feed?a=1&b=2', true],
            'file url'    => ['file:///etc/passwd', false],
            'local path'  => ['/etc/passwd', false],
            'relative'    => ['feed.xml', false],
            'ftp'         => ['ftp://example.org/feed', false],
            'gopher'      => ['gopher://127.0.0.1:25/', false],
            'javascript'  => ['javascript:alert(1)', false],
            'with space'  => ['http://example.org/a b', false],
            'newline'     => ["http://example.org/\r\nX: y", false],
            'empty'       => ['', false],
            'null'        => [null, false],
            'array'       => [['http://example.org/'], false],
        ];
    }

    public function test_clean_entry_drops_non_http_feeds(): void
    {
        $this->assertSame('', Opml::cleanEntry(['feed' => 'file:///etc/passwd'])['feed']);
        $this->assertSame('http://a.example/f', Opml::cleanEntry(['feed' => 'http://a.example/f'])['feed']);
    }

    public function test_load_opml_ignores_non_http_feeds(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'opml');
        file_put_contents($file, '<?xml version="1.0"?><opml version="1.1"><head><title>t</title></head><body>'
            . '<outline text="Bad" xmlUrl="file:///etc/passwd"/>'
            . '<outline text="Good" xmlUrl="http://good.example/feed"/></body></opml>');
        $planet = new Planet(new PlanetConfig([]));
        $planet->loadOpml($file);
        unlink($file);

        $this->assertCount(1, $planet->getPeople());
        $this->assertSame('http://good.example/feed', $planet->getPeople()[0]->getFeed());
    }

    public function test_login_throttle_locks_and_expires(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'throttle');
        $throttle = new LoginThrottle($file);
        $t = 1_000_000;

        for ($i = 0; $i < LoginThrottle::MAX_FAILURES - 1; $i++) {
            $throttle->recordFailure('1.2.3.4', $t + $i);
        }
        $this->assertSame(0, $throttle->retryAfter('1.2.3.4', $t + 10));

        $throttle->recordFailure('1.2.3.4', $t + 10);
        $this->assertGreaterThan(0, $throttle->retryAfter('1.2.3.4', $t + 11));
        $this->assertSame(0, $throttle->retryAfter('5.6.7.8', $t + 11), 'other clients are not affected');
        $this->assertSame(0, $throttle->retryAfter('1.2.3.4', $t + LoginThrottle::WINDOW + 11), 'the lock expires');

        $throttle->recordFailure('9.9.9.9', $t);
        $throttle->reset('9.9.9.9');
        $this->assertStringNotContainsString(hash('sha256', '9.9.9.9'), (string) file_get_contents($file));
        $this->assertStringNotContainsString('1.2.3.4', (string) file_get_contents($file), 'addresses are hashed');
        unlink($file);
    }
}
