<?php

declare(strict_types=1);

namespace RssBridge\Tests;

use BadDragonBridge;
use BMDSystemhausBlogBridge;
use BridgeAbstract;
use NullCache;
use NullLogger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PirateCommunityBridge;
use RedditBridge;
use SkimfeedBridge;

final class DetectParametersTest extends TestCase
{
    /**
     * @param class-string<BridgeAbstract> $bridgeClass
     * @param array<string, string>|null $expectedParameters
     */
    #[DataProvider('provideUrls')]
    public function test(string $bridgeClass, string $url, ?array $expectedParameters): void
    {
        $bridge = new $bridgeClass(new NullCache(), new NullLogger());

        $this->assertSame($expectedParameters, $bridge->detectParameters($url));
    }

    /**
     * @return iterable<string, array{class-string<BridgeAbstract>, string, array<string, string>|null}>
     */
    public static function provideUrls(): iterable
    {
        yield 'no query' => [PirateCommunityBridge::class, 'https://raymanpc.com/forum/viewtopic.php', null];
        yield 'no path' => [PirateCommunityBridge::class, 'https://raymanpc.com?t=12', null];
        yield 'topic' => [PirateCommunityBridge::class, 'https://raymanpc.com/forum/viewtopic.php?t=12', ['t' => '12']];

        yield 'no user name' => [RedditBridge::class, 'https://old.reddit.com/user', null];
        yield 'user name' => [RedditBridge::class, 'https://old.reddit.com/user/foo', ['context' => 'user', 'u' => 'foo']];

        yield 'single sku' => [
            BadDragonBridge::class,
            'https://bad-dragon.com/shop/clearance?skus=foo',
            ['skus' => 'foo', 'category' => 'all', 'context' => 'Clearance'],
        ];

        yield 'no accepted language' => [BMDSystemhausBlogBridge::class, 'https://www.bmd.com', ['country' => 'at']];

        yield 'skimfeed homepage' => [SkimfeedBridge::class, 'https://skimfeed.com', null];
        yield 'grouped channel' => [
            SkimfeedBridge::class,
            'https://skimfeed.com/news/reddit.html',
            ['context' => SkimfeedBridge::CONTEXT_TECH_NEWS, 'tech_channel' => '/news/reddit.html'],
        ];
    }
}
