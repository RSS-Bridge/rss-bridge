<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OfflineContextDevBridge extends ContextDevBridge
{
    /** @var list<array{string, array, array}> */
    public array $requests = [];
    public string $response = '';

    public function getShortName(): string
    {
        return ContextDevBridge::class;
    }

    protected function getContents(string $url, array $headers, array $options): string
    {
        $this->requests[] = [$url, $headers, $options];
        return $this->response;
    }
}

final class ContextDevBridgeTest extends TestCase
{
    protected function tearDown(): void
    {
        Configuration::loadConfiguration();
    }

    public function testSearchFeed(): void
    {
        Configuration::loadConfiguration([], ['RSSBRIDGE_ContextDevBridge_api_key' => 'fixture']);
        $bridge = new OfflineContextDevBridge(new ArrayCache(), new NullLogger());
        $bridge->response = Json::encode(['results' => [
            ['url' => 'https://example.org/a', 'title' => 'A', 'description' => '<b>Text</b>', 'published_at' => '2026-01-01T00:00:00Z'],
            ['url' => 'https://example.org/a'],
            ['url' => 'javascript:bad'],
            ['url' => 'https://user:pass@example.org/'],
            ['url' => "https://example.org/a\nnext"],
            ['url' => 'https://example.org/b', 'title' => null, 'published_at' => null],
        ]]);
        $bridge->loadConfiguration();
        $bridge->setInput(['q' => 'orchards & bees']);
        $this->assertSame('Context.dev Web Search: orchards & bees', $bridge->getName());
        $this->assertSame([], $bridge->requests);
        $bridge->collectData();

        $this->assertCount(1, $bridge->requests);
        [$url, $headers, $options] = $bridge->requests[0];
        $this->assertSame('https://api.context.dev/v1/search', $url);
        $this->assertContains('Authorization: Bearer fixture', $headers);
        $this->assertContains('Content-Type: application/json', $headers);
        $this->assertFalse($options[CURLOPT_FOLLOWLOCATION]);
        $this->assertSame(['query' => 'orchards & bees', 'limit' => 10], Json::decode($options[CURLOPT_POSTFIELDS]));
        $items = $bridge->getItems();
        $this->assertSame(['https://example.org/a', 'https://example.org/b'], array_column($items, 'uri'));
        $this->assertSame('&lt;b&gt;Text&lt;/b&gt;', $items[0]['content']);
        $this->assertSame(1767225600, FeedItem::fromArray($items[0])->getTimestamp());
        $this->assertSame('https://example.org/b', $items[1]['title']);
        $this->assertSame('', $items[1]['content']);
        $this->assertArrayNotHasKey('timestamp', $items[1]);
    }

    #[DataProvider('invalidConfiguration')]
    public function testRefusesUnsafeRequests(string $key, int $retries, string $query, string $error, int $code): void
    {
        Configuration::loadConfiguration([
            'ContextDevBridge' => ['api_key' => $key],
            'http' => ['retries' => $retries],
        ]);
        $bridge = new OfflineContextDevBridge(new ArrayCache(), new NullLogger());
        $bridge->loadConfiguration();
        $bridge->setInput(['q' => $query]);
        $this->expectExceptionMessage($error);
        $this->expectExceptionCode($code);
        try {
            $bridge->collectData();
        } finally {
            $this->assertSame([], $bridge->requests);
        }
    }

    public function testInvalidJsonDoesNotExposeResponse(): void
    {
        Configuration::loadConfiguration([], ['RSSBRIDGE_ContextDevBridge_api_key' => 'fixture']);
        $bridge = new OfflineContextDevBridge(new ArrayCache(), new NullLogger());
        $bridge->loadConfiguration();
        $bridge->setInput(['q' => 'test']);
        $bridge->response = 'private response text';
        $this->expectExceptionCode(500);
        $this->expectExceptionMessage('Context.dev returned invalid JSON.');
        $bridge->collectData();
    }

    public static function invalidConfiguration(): iterable
    {
        yield 'blank key' => [' ', 0, 'query', 'api_key', 500];
        yield 'injected header' => ["key\nOther: value", 0, 'query', 'api_key', 500];
        yield 'automatic retries' => ['fixture', 1, 'query', 'retries', 500];
        yield 'long query' => ['fixture', 0, str_repeat('x', 501), '500', 400];
        yield 'malformed UTF-8' => ['fixture', 0, "\xff", 'UTF-8', 400];
    }
}
