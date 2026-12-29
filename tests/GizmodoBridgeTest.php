<?php

declare(strict_types=1);

namespace RssBridge\Tests;

use PHPUnit\Framework\TestCase;

final class GizmodoBridgeTest extends TestCase
{
    public function testCollectDataUsesCurrentFeedUrl(): void
    {
        $bridge = new class (new \ArrayCache(), new \NullLogger()) extends \GizmodoBridge {
            public string $requestedUrl = '';
            public int $requestedMaxItems = 0;

            public function collectExpandableDatas(string $url, $maxItems = -1, array $headers = []): void
            {
                $this->requestedUrl = $url;
                $this->requestedMaxItems = (int) $maxItems;
            }
        };

        $bridge->collectData();

        $this->assertSame('https://gizmodo.com/feed', $bridge->requestedUrl);
        $this->assertSame(20, $bridge->requestedMaxItems);
    }
}
