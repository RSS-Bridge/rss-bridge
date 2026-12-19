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

    #[RunInSeparateProcess]
    public function testGeneratedTitleOfContentWithoutSpaces(): void
    {
        $sample = (object) [
            'meta' => ['name' => 'Feed', 'uri' => 'https://example.com/'],
            'items' => [
                ['uri' => 'https://example.com/1', 'content' => '<p>' . str_repeat('漢字', 100) . '</p>'],
                ['uri' => 'https://example.com/2', 'content' => str_repeat('a', 200)],
            ],
        ];
        $feed = simplexml_load_string($this->formatData('Atom', $sample));

        // 140 bytes is 46 whole characters, so the cut must not split a character
        $this->assertSame(str_repeat('漢字', 23) . '...', (string) $feed->entry[0]->title);
        $this->assertSame(str_repeat('a', 140) . '...', (string) $feed->entry[1]->title);
    }
}
