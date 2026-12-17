<?php

declare(strict_types=1);

namespace RssBridge\Tests;

use PHPUnit\Framework\TestCase;

final class BridgeFactoryTest extends TestCase
{
    public function testNormalizeBridgeName(): void
    {
        $this->assertSame('TwitterBridge', \BridgeFactory::normalizeBridgeName('TwitterBridge'));
        $this->assertSame('TwitterBridge', \BridgeFactory::normalizeBridgeName('TwitterBridge.php'));
        $this->assertSame('TwitterBridge', \BridgeFactory::normalizeBridgeName('Twitter'));
        //        $this->assertSame('TwitterBridge', $sut->createBridgeClassName('twitterbridge'));
        //        $this->assertSame('TwitterBridge', $sut->createBridgeClassName('twitter'));
        //        $this->assertSame('TwitterBridge', $sut->createBridgeClassName('tWitTer'));
        //        $this->assertSame('TwitterBridge', $sut->createBridgeClassName('TWITTERBRIDGE'));
    }
}
