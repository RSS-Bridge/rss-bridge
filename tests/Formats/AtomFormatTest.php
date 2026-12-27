<?php

/**
 * AtomFormat - RFC 4287: The Atom Syndication Format
 * https://tools.ietf.org/html/rfc4287
 */

declare(strict_types=1);

namespace RssBridge\Tests\Formats;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

require_once __DIR__ . '/BaseFormatTestCase.php';

final class AtomFormatTest extends BaseFormatTestCase
{
    private const PATH_EXPECTED = self::PATH_SAMPLES . 'expectedAtomFormat/';

    #[DataProvider('sampleProvider')]
    #[RunInSeparateProcess]
    public function testOutput(string $name, string $path): void
    {
        $data = $this->formatData('Atom', $this->loadSample($path));
        $this->assertNotFalse(simplexml_load_string($data));

        $expected = self::PATH_EXPECTED . $name . '.xml';
        $this->assertXmlStringEqualsXmlFile($expected, $data);
    }

    public function testInvalidXmlCharacters(): void
    {
        $text = "a\x03b\u{FFFE}c";
        $data = $this->formatData('Atom', (object) [
            'meta' => ['name' => $text, 'uri' => 'https://example.com/'],
            'items' => [['uri' => 'https://example.com/' . $text, 'title' => $text, 'content' => $text, 'categories' => [$text]]],
        ]);

        $feed = simplexml_load_string($data);
        $this->assertNotFalse($feed);
        // Newer libxml versions replace control characters with U+FFFD
        $this->assertSame('abc', str_replace("\u{FFFD}", '', (string) $feed->entry->content));
    }
}
