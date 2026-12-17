<?php

declare(strict_types=1);

namespace RssBridge\Tests;

use Ipv4Address;
use PHPUnit\Framework\TestCase;

final class Ipv4AddressTest extends TestCase
{
    public function test(): void
    {
        $reserved = [
            '127.0.0.1',
            '169.254.1.1',
        ];
        $private = [
            '10.1.1.1',
            '100.64.0.0',
            '100.64.0.1',
            '100.100.100.200',
            '100.127.255.255',
            '192.168.1.1',
            '172.16.1.1',
        ];
        $public = [
            '11.1.1.1',
            '100.63.255.255',
            '100.128.0.0',
            '192.169.1.1',
            '172.115.1.1',
        ];

        foreach ($reserved as $ip) {
            $address = Ipv4Address::fromString($ip);
            $this->assertTrue($address->isReserved(), $ip);
            $this->assertFalse($address->isPublic(), $ip);
        }

        foreach ($private as $ip) {
            $address = Ipv4Address::fromString($ip);
            $this->assertTrue($address->isPrivate(), $ip);
            $this->assertFalse($address->isPublic(), $ip);
        }

        foreach ($public as $ip) {
            $address = Ipv4Address::fromString($ip);
            $this->assertTrue($address->isPublic(), $ip);
            $this->assertFalse($address->isPrivate(), $ip);
        }
    }
}
