<?php

class FSecureBlogBridge extends BridgeAbstract
{
    const NAME = 'F-Secure Blog';

    const URI = 'https://www.f-secure.com';

    const DESCRIPTION = 'F-Secure Blog';

    const MAINTAINER = 'simon816';

    const PARAMETERS = [
        '' => [
            'topics' => [
                'name' => 'Blog topics',
                'exampleValue' => 'hacking',
            ],
            'language' => [
                'name' => 'Language',
                'required' => true,
                'defaultValue' => 'en',
            ],
            'oldest_date' => [
                'name' => 'Oldest article date',
                'exampleValue' => '-6 months',
            ],
        ],
    ];

    private int $oldest = 0;

    public function getURI(): string
    {
        $lang = $this->getInput('language') or 'en';
        return self::URI . "/apiv2/articles/{$lang}";
    }

    public function collectData(): void
    {
        $this->items = [];

        $this->oldest = strtotime($this->getInput('oldest_date')) ?: 0;

        $topics = $this->getInput('topics');

        $topicsArr = [];
        if (!empty($topics)) {
            foreach (explode(',', $topics) as $topic) {
                if ($topic === 'all') {
                    $topicsArr = [];
                    break;
                } elseif (!empty($topic)) {
                    $topicsArr[] = $topic;
                }
            }
        }

        $responseData = getContents($this->getURI());
        $articles = Json::decode($responseData);

        // Filter to articles and within the oldest date
        $articles = array_filter($articles, function (array $item) use ($topicsArr): bool {
            $filter = $item['typeOfNews'] === 'article'
                && strtotime($item['firstPublishedAt']) >= $this->oldest;

            if ($filter && $topicsArr) {
                $foundTopic = false;
                foreach ($item['topic'] as $topic) {
                    if (in_array($topic, $topicsArr, true)) {
                        $foundTopic = true;
                        break;
                    }
                }
                $filter = $foundTopic;
            }

            return $filter;
        });
        // Limit to 20 articles
        $articles = array_splice($articles, 0, 20);

        foreach ($articles as $article) {
            $url = self::URI . $article['url'];
            $this->collectArticle($url);
        }
    }

    private function collectArticle(string $url): void
    {
        $rssItem = [
            'uri' => $url,
            'uid' => $url,
        ];

        $html = getSimpleHTMLDOMCached($url);

        // Grab the rendered HTML of the article
        $content = $html->find('div[id^="article-content-"]', 0)->innertext;

        // Get JSON encoded properties of the article
        $pageData = $html->find('#__NEXT_DATA__', 0);
        $data = Json::decode($pageData->innertext);
        $properties = $data['props']['pageProps']['pageData']['properties'];

        // Some properties are easiest found in the JSON schema
        $author = null;
        $categories = [];
        $schemas = $html->find('script[type="application/ld+json"]');
        foreach ($schemas as $schemaElem) {
            $data = Json::decode($schemaElem->innertext);
            if ($data['@type'] === 'Article') {
                $author = $data['author']['name'];
                $categories = $data['keywords'];
            }
        }

        $rssItem['title'] = $properties['title'];
        $rssItem['timestamp'] = $properties['firstPublishedAt'];
        $rssItem['author'] = $author;
        $img = $properties['ogImage'];
        $rssItem['enclosures'] = $img ? [self::URI . $img] : [];
        $rssItem['categories'] = $categories;
        $rssItem['content'] = $content;

        $this->items[] = $rssItem;
    }
}
