<?php

declare(strict_types=1);

namespace RssBridge\Tests;

use CacheInterface;
use PHPUnit\Framework\TestCase;

final class CacheImplementationTest extends TestCase
{
    public static function getCacheClassNames(): array
    {
        $caches = [];
        foreach (glob(PATH_LIB_CACHES . '*.php') as $path) {
            $caches[] = [basename($path, '.php')];
        }
        return $caches;
    }

    /**
     * @dataProvider getCacheClassNames
     */
    public function testClassName($path): void
    {
        $this->assertSame(ucfirst($path), $path, 'class name must start with uppercase character');
        $this->assertEquals(0, substr_count($path, ' '), 'class name must not contain spaces');
        $this->assertStringEndsWith('Cache', $path, 'class name must end with "Cache"');
    }

    /**
     * @dataProvider getCacheClassNames
     */
    public function testClassType($path): void
    {
        $this->assertTrue(is_subclass_of($path, CacheInterface::class), 'class must be subclass of CacheInterface');
    }
}
