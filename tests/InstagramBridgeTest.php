<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InstagramBridgeTest extends TestCase
{
    private const SEARCH_URL = 'https://www.instagram.com/web/search/topsearch/?query=nasa';

    private const USERS_JSON = '{"users": [{"user": {"username": "nasa_fan", "pk": "1"}}, {"user": {"username": "NASA", "pk": "528817151"}}]}';

    public function testUserIdIsUsedInGraphqlQuery(): void
    {
        $cache = new ArrayCache();

        $urls = $this->collectRequestedUrls($cache, self::USERS_JSON);

        $this->assertCount(2, $urls);
        $this->assertSame(self::SEARCH_URL, $urls[0]);
        $this->assertStringContainsString('graphql/query/', $urls[1]);
        $this->assertStringContainsString('"id"%3A"528817151"', $urls[1]);
        $this->assertSame('528817151', $cache->get('InstagramBridge_nasa'));
    }

    #[DataProvider('provideSearchResultsWithoutUser')]
    public function testFallbackIsUsedWithoutUserId(string $searchResult): void
    {
        $urls = $this->collectRequestedUrls(new ArrayCache(), $searchResult);

        $this->assertSame([self::SEARCH_URL, 'https://www.instagram.com/nasa/embed/'], $urls);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideSearchResultsWithoutUser(): iterable
    {
        yield 'no user found' => ['{"users": []}'];
        yield 'login page' => ['<html></html>'];
        yield 'empty response' => [''];
    }

    /**
     * @return string[]
     */
    private function collectRequestedUrls(CacheInterface $cache, string $searchResult): array
    {
        $bridge = new class ($cache, new NullLogger()) extends InstagramBridge {
            /**
             * @var string[]
             */
            public array $urls = [];

            public string $searchResult = '';

            protected function getContents(string $uri): string
            {
                $this->urls[] = $uri;
                if (str_contains($uri, 'topsearch')) {
                    return $this->searchResult;
                }
                if (str_ends_with($uri, '/embed/')) {
                    return '<html><body>' . str_repeat('<script>1</script>', 4) . '</body></html>';
                }

                return '{"data": {"user": {"edge_owner_to_timeline_media": {"edges": []}}}}';
            }
        };
        $bridge->searchResult = $searchResult;
        $bridge->setInput(['context' => 'Username', 'u' => 'nasa']);
        $bridge->collectData();

        return $bridge->urls;
    }
}
