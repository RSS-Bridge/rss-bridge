<?php

/**
 * JsonFormat - JSON Feed Version 1
 * https://jsonfeed.org/version/1
 */

declare(strict_types=1);

namespace RssBridge\Tests\Formats;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

require_once __DIR__ . '/BaseFormatTestCase.php';

final class JsonFormatTest extends BaseFormatTestCase
{
    private const PATH_EXPECTED = self::PATH_SAMPLES . 'expectedJsonFormat/';

    #[DataProvider('sampleProvider')]
    #[RunInSeparateProcess]
    public function testOutput(string $name, string $path): void
    {
        $data = $this->formatData('Json', $this->loadSample($path));
        $this->assertNotNull(json_decode($data), 'invalid JSON output: ' . json_last_error_msg());

        $expected = self::PATH_EXPECTED . $name . '.json';
        $this->assertJsonStringEqualsJsonFile($expected, $data);
    }
}
