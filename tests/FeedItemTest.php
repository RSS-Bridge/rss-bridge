<?php

declare(strict_types=1);

namespace RssBridge\Tests;

use PHPUnit\Framework\TestCase;

final class FeedItemTest extends TestCase
{
    public function test(): void
    {
        $item = [
            'title' => 'kek',
        ];
        $feedItem = \FeedItem::fromArray($item);
        $this->assertSame('kek', $feedItem->getTitle());
    }
}
