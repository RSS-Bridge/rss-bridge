<?php

declare(strict_types=1);

namespace RssBridge\Tests;

use ArrayCache;
use BridgeFactory;
use Configuration;
use DisplayAction;
use HttpClient;
use NullLogger;
use PHPUnit\Framework\TestCase;
use Request;
use Response;

final class CssSelectorBridgeTest extends TestCase
{
    public function testCustomTimeoutAppliesToExpandedArticles(): void
    {
        global $container;
        $previousContainer = $container;
        Configuration::loadConfiguration([
            'cache' => ['custom_timeout' => true],
            'http' => ['allow_private_addresses' => true, 'allow_reserved_addresses' => true],
        ]);

        $cache = new ArrayCache();
        $logger = new NullLogger();
        $client = $this->createMock(HttpClient::class);
        $articleLoads = 0;
        $client->method('request')->willReturnCallback(static function (string $url) use (&$articleLoads): Response {
            if ($url === 'http://127.0.0.1/article') {
                $articleLoads++;
                return new Response('<html><head><title>Article</title></head><body><article>Version '
                    . $articleLoads . '</article></body></html>', 200);
            }
            return new Response(
                '<html><head><title>Blog</title></head><body><a href="http://127.0.0.1/article">Article</a></body></html>',
                200
            );
        });
        $container = ['cache' => $cache, 'http_client' => $client];

        $display = new DisplayAction($cache, $logger, new BridgeFactory($cache, $logger));
        $input = [
            'bridge' => 'CssSelector',
            'format' => 'Json',
            'home_page' => 'http://127.0.0.1/',
            'url_selector' => 'a',
            'content_selector' => 'article',
        ];
        $default = Request::fromCli($input);
        $uncached = Request::fromCli($input + ['_cache_timeout' => '0']);
        $custom = Request::fromCli($input + ['_cache_timeout' => '60']);

        try {
            $this->assertStringContainsString('Version 1', $display($default)->getBody());
            $this->assertStringContainsString('Version 2', $display($uncached)->getBody());
            $this->assertStringContainsString('Version 3', $display($uncached)->getBody());
            $this->assertStringContainsString('Version 4', $display($custom)->getBody());
            $this->assertStringContainsString('Version 4', $display($custom)->getBody());
            $this->assertStringContainsString('Version 1', $display($default)->getBody());

            Configuration::setConfig('cache', 'custom_timeout', false);
            $this->assertStringContainsString('Version 1', $display($uncached)->getBody());
        } finally {
            $container = $previousContainer;
            Configuration::loadConfiguration();
        }
    }
}
