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

    public function testIntegerUid(): void
    {
        $feedItem = \FeedItem::fromArray(['uid' => 12345]);
        $this->assertSame(sha1('12345'), $feedItem->getUid());
    }
}
