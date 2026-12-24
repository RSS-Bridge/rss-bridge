<?php

/**
 * MrssFormat - RSS 2.0 + Media RSS
 * http://www.rssboard.org/rss-specification
 * http://www.rssboard.org/media-rss
 */

declare(strict_types=1);

namespace RssBridge\Tests\Formats;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

require_once __DIR__ . '/BaseFormatTestCase.php';

final class MrssFormatTest extends BaseFormatTestCase
{
    private const PATH_EXPECTED = self::PATH_SAMPLES . 'expectedMrssFormat/';

    #[DataProvider('sampleProvider')]
    #[RunInSeparateProcess]
    public function testOutput(string $name, string $path): void
    {
        $data = $this->formatData('Mrss', $this->loadSample($path));
        $this->assertNotFalse(simplexml_load_string($data));

        $expected = self::PATH_EXPECTED . $name . '.xml';
        $this->assertXmlStringEqualsXmlFile($expected, $data);
    }

    public function testInvalidXmlCharacters(): void
    {
        $text = "a\x03b\u{FFFE}c";
        $data = $this->formatData('Mrss', (object) [
            'meta' => ['name' => $text, 'uri' => 'https://example.com/'],
            'items' => [['uri' => 'https://example.com/' . $text, 'title' => $text, 'content' => $text, 'categories' => [$text]]],
        ]);

        $feed = simplexml_load_string($data);
        $this->assertNotFalse($feed);
        // Newer libxml versions replace control characters with U+FFFD
        $this->assertSame('abc', str_replace("\u{FFFD}", '', (string) $feed->channel->item->description));
    }
}
