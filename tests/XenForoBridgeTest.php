<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class XenForoBridgeTest extends TestCase
{
    public function testPathStyleUrlHasThreadId(): void
    {
        $this->assertTrue(XenForoBridge::hasThreadId('https://xenforo.com/community/threads/guide-to-suggestions.2285/'));
        $this->assertTrue(XenForoBridge::hasThreadId('https://xenforo.com/community/threads/guide-to-suggestions.2285'));
    }

    public function testQueryStyleUrlHasThreadId(): void
    {
        $this->assertTrue(XenForoBridge::hasThreadId('https://example.com/board/index.php?threads/some-slug.2634663'));
        $this->assertTrue(XenForoBridge::hasThreadId('https://example.com/board/index.php?threads/some-slug.2634663/'));
    }

    public function testUrlWithoutThreadIdIsRejected(): void
    {
        $this->assertFalse(XenForoBridge::hasThreadId('https://example.com/board/index.php'));
        $this->assertFalse(XenForoBridge::hasThreadId('https://example.com/board/index.php?forums/general/'));
        $this->assertFalse(XenForoBridge::hasThreadId('https://example.com/board/threads/some-slug'));
    }
}
