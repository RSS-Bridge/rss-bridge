<?php

declare(strict_types=1);

namespace RssBridge\Tests;

use Configuration;
use PHPUnit\Framework\TestCase;

final class FindfeedActionTest extends TestCase
{
    protected function setUp(): void
    {
        Configuration::loadConfiguration([
            'system' => [
                'enabled_bridges' => ['BandcampBridge'],
            ],
        ]);
    }

    public function testFeedUrlHasTheToken(): void
    {
        $request = $this->createRequest()->withAttribute('token', 'a+b c');

        $this->assertSame(
            './?action=display&context=By+tag&tag=ambient&bridge=BandcampBridge&format=Html&token=a%2Bb+c',
            $this->findFeedUrl($request)
        );
    }

    public function testFeedUrlWithoutToken(): void
    {
        $this->assertSame(
            './?action=display&context=By+tag&tag=ambient&bridge=BandcampBridge&format=Html',
            $this->findFeedUrl($this->createRequest())
        );
    }

    private function createRequest(): \Request
    {
        $_GET = [
            'action' => 'findfeed',
            'format' => 'Html',
            'url' => 'https://bandcamp.com/tag/ambient',
        ];

        return \Request::fromGlobals();
    }

    private function findFeedUrl(\Request $request): string
    {
        $bridgeFactory = new \BridgeFactory(new \NullCache(), new \NullLogger());
        $response = (new \FindfeedAction($bridgeFactory))($request);

        return \Json::decode($response->getBody())[0]['url'];
    }
}
