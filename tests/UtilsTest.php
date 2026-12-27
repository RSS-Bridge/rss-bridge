<?php

declare(strict_types=1);

namespace RssBridge\Tests;

use PHPUnit\Framework\TestCase;

final class UtilsTest extends TestCase
{
    protected function setUp(): void
    {
        \Configuration::loadConfiguration();
    }

    public function testConvertLazyLoading(): void
    {
        $html = '<img data-src="foo.png" src="">';
        $expected = '<img src="foo.png">';
        $this->assertSame($expected, convertLazyLoading($html));
    }

    public function testParseSrcSet(): void
    {
        $srcset = 'elva-fairy-480w.jpg 480w, elva-fairy-800w.jpg 800w';
        $expected = [
            '480w' => 'elva-fairy-480w.jpg',
            '800w' => 'elva-fairy-800w.jpg',
        ];
        $this->assertSame($expected, parseSrcset($srcset));
        $this->assertSame('elva-fairy-800w.jpg', parseSrcsetLargestImageUrl($srcset));
    }

    public function testTruncate(): void
    {
        $this->assertSame('f...', truncate('foo', 1));
        $this->assertSame('fo...', truncate('foo', 2));
        $this->assertSame('foo', truncate('foo', 3));
        $this->assertSame('foo', truncate('foo', 4));
        $this->assertSame('fo[...]', truncate('foo', 2, '[...]'));
    }

    public function testFormatBytes(): void
    {
        $this->assertSame('1 B', format_bytes(1));
        $this->assertSame('1 KB', format_bytes(1024));
        $this->assertSame('1 MB', format_bytes(1024 ** 2));
        $this->assertSame('1 GB', format_bytes(1024 ** 3));
        $this->assertSame('1 TB', format_bytes(1024 ** 4));
    }

    public function testSanitizePathName(): void
    {
        $this->assertSame('index.php', _sanitize_path_name('/home/satoshi/rss-bridge/index.php', '/home/satoshi/rss-bridge'));
        $this->assertSame('tests/UtilsTest.php', _sanitize_path_name('/home/satoshi/rss-bridge/tests/UtilsTest.php', '/home/satoshi/rss-bridge'));
        $this->assertSame('bug in lib/kek.php', _sanitize_path_name('bug in /home/satoshi/rss-bridge/lib/kek.php', '/home/satoshi/rss-bridge'));
    }

    public function testSanitizePathNameInErrorMessage(): void
    {
        $raw = 'Error: Argument 1 passed to foo() must be an instance of kk, string given, called in /home/satoshi/rss-bridge/bridges/RumbleBridge.php';
        $sanitized = 'Error: Argument 1 passed to foo() must be an instance of kk, string given, called in bridges/RumbleBridge.php';
        $this->assertSame($sanitized, _sanitize_path_name($raw, '/home/satoshi/rss-bridge'));
    }

    public function testCreateRandomString(): void
    {
        $this->assertSame(2, strlen(create_random_string(1)));
        $this->assertSame(4, strlen(create_random_string(2)));
        $this->assertSame(6, strlen(create_random_string(3)));
    }

    public function testUrljoin(): void
    {
        $base = '/';
        $rel = 'https://example.com/foo';

        $url = urljoin($base, $rel);

        $this->assertSame($rel, $url);
    }

    public function testStripWithDelimiters(): void
    {
        $this->assertSame('foobar', stripWithDelimiters('foo<i>a</i>bar<i>b</i>', '<i>', '</i>'));

        // Sections which are never closed are left as they are
        $unclosed = '<p>foo</p><meta itemprop="image" content="bar"';
        $this->assertSame($unclosed, stripWithDelimiters($unclosed, '<meta itemprop="image"', '>'));
        $this->assertSame('foo<i>b', stripWithDelimiters('<i>a</i>foo<i>b', '<i>', '</i>'));
    }

    public function testStripRecursiveHTMLSection(): void
    {
        $start = '<div class="ads">';
        $this->assertSame('foobar', stripRecursiveHTMLSection('foo<div class="ads"><div>ads</div>ads</div>bar', 'div', $start));

        // Sections which are never closed are left as they are
        $this->assertSame('foo<div class="ads">b', stripRecursiveHTMLSection('<div class="ads">a</div>foo<div class="ads">b', 'div', $start));
        $unclosed = '<p>' . str_repeat('foo ', 20) . '</p><div class="ads"><div>bar</div>';
        $this->assertSame($unclosed, stripRecursiveHTMLSection($unclosed, 'div', $start));
    }
}
