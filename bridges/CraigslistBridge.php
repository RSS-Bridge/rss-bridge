<?php

class CraigslistBridge extends BridgeAbstract
{
    const NAME = 'Craigslist';

    const URI = 'https://craigslist.org/';

    const DESCRIPTION = 'Returns craigslist search results';

    const PARAMETERS = [
        [
            'region' => [
                'name' => 'Region',
                'title' => 'The subdomain before craigslist.org in the URL',
                'exampleValue' => 'sfbay',
                'pattern' => '\w+',
                'required' => true,
            ],
            'search' => [
                'name' => 'Search Query',
                'title' => 'Everything in the URL after /search/',
                'exampleValue' => 'sya?query=laptop',
                'required' => true,
            ],
            'limit' => [
                'name' => 'Number of Posts',
                'type' => 'number',
                'title' => 'The maximum number of posts is 120. Use 0 for unlimited posts.',
                'defaultValue' => '25',
            ],
        ],
    ];

    const TEST_DETECT_PARAMETERS = [
        'https://sfbay.craigslist.org/search/sya?query=laptop' => [
            'region' => 'sfbay',
            'search' => 'sya?query=laptop',
        ],
        'https://newyork.craigslist.org/search/sss?query=32gb+flash+drive&bundleDuplicates=1&max_price=20' => [
            'region' => 'newyork',
            'search' => 'sss?query=32gb+flash+drive&bundleDuplicates=1&max_price=20',
        ],
        'https://www.craigslist.org/search/city/sunnyvale-ca?cat=sya&condition=10&condition=20' => [
            'region' => 'www',
            'search' => 'city/sunnyvale-ca?cat=sya&condition=10&condition=20',
        ],
    ];

    const URL_REGEX = '/^https:\/\/(?<region>\w+).craigslist.org\/search\/(?<search>.+)/';

    public function detectParameters(string $url): ?array
    {
        if (preg_match(self::URL_REGEX, $url, $matches)) {
            return [
                'region' => $matches['region'],
                'search' => $matches['search'],
            ];
        }
        return null;
    }

    public function getURI(): string
    {
        if ($this->getInput('region') !== null) {
            $domain = 'https://' . $this->getInput('region') . '.craigslist.org/search/';
            return urljoin($domain, $this->getInput('search'));
        }
        return parent::getURI();
    }

    public function collectData(): void
    {
        $html = $this->getSearchPage();

        $results = $html->find('.cl-static-search-result');
        $queryResultsImages = $this->getQueryResultsImages($html);

        // Limit the number of posts
        if ($this->getInput('limit') > 0) {
            $results = array_slice($results, 0, $this->getInput('limit'));
        }

        $i = 0;
        foreach ($results as $post) {
            $item = [];

            $itemUri = $post->find('a', 0)->href;

            $item['uri'] = $itemUri;
            $item['title'] = $post->getAttribute('title');
            $item['uid'] = $itemUri;

            $price = $post->find('.price', 0)->plaintext ?? '';
            $location = $post->find('.location', 0)->plaintext ?? '';
            $item['content'] = sprintf('%s %s', $price, $location);

            // Craigslist's list of images has the same order but leaves some posts out, so pair by title
            $images = [];
            if (isset($queryResultsImages[$i]) && $queryResultsImages[$i]['title'] === $this->normalizeTitle($item['title'])) {
                $images = $queryResultsImages[$i]['images'];
                $i++;
            }
            if (! empty($images)) {
                $item['content'] .= '<br>';
                foreach ($images as $imageUrl) {
                    $item['content'] .= '<img src="' . $imageUrl . '">';
                    $item['enclosures'][] = $imageUrl;
                }
            }

            $this->items[] = $item;
        }
    }

    /**
     * Craigslist redirects REGION.craigslist.org/search/... to an address on www.craigslist.org,
     * whose form depends on the search, and short region names such as "sf" to the full name first.
     * Redirects are not followed by default, so follow them here, staying on craigslist.org.
     */
    private function getSearchPage(): \simple_html_dom
    {
        $url = $this->getURI();
        for ($i = 0; $i < 4; $i++) {
            if (! preg_match('#^https://([a-z0-9-]+\.)*craigslist\.org/#i', $url)) {
                throwServerException('Not a craigslist.org address: ' . $url);
            }
            try {
                return getSimpleHTMLDOM($url);
            } catch (HttpException $e) {
                $location = $e->response->getHeader('location');
                if (! in_array($e->getCode(), [301, 302, 307, 308], true) || ! $location) {
                    throw $e;
                }
                $url = urljoin($url, $location);
            }
        }
        throwServerException('Too many redirects for ' . $this->getURI());
    }

    private function getQueryResultsImages(\simple_html_dom $html): array
    {
        $images = [];

        // Find the JSON-LD script tag containing search results
        $jsonLdScript = $html->find('script#ld_searchpage_results', 0);

        if ($jsonLdScript) {
            $jsonContent = trim($jsonLdScript->innertext);
            $jsonData = json_decode($jsonContent);

            if (isset($jsonData->itemListElement) && is_array($jsonData->itemListElement)) {
                foreach ($jsonData->itemListElement as $item) {
                    $images[] = [
                        'title' => $this->normalizeTitle($item->item->name ?? ''),
                        'images' => (array) ($item->item->image ?? []),
                    ];
                }
            }
        }

        return $images;
    }

    private function normalizeTitle(string $title): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($title, ENT_QUOTES | ENT_HTML5)));
    }
}
