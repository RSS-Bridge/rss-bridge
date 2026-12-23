<?php

class FeedMergeBridge extends FeedExpander
{
    const MAINTAINER = 'dvikan';

    const NAME = 'FeedMerge';

    const URI = 'https://github.com/RSS-Bridge/rss-bridge';

    const DESCRIPTION = <<<'TEXT'
        This bridge merges two or more feeds into a single feed. <br>
        Default 10 latest items are fetched from each individual feed. <br>
        Items with identical url or title are considered duplicates (and are removed). <br>
    TEXT;

    const PARAMETERS = [
        [
            'feed_name' => [
                'name' => 'Feed name',
                'type' => 'text',
                'exampleValue' => 'FeedMerge',
            ],
            'feed_1' => [
                'name' => 'Feed url',
                'type' => 'text',
                'required' => true,
                'exampleValue' => 'https://lorem-rss.herokuapp.com/feed?unit=day',
            ],
            'feed_2' => [
                'name' => 'Feed url',
                'type' => 'text',
            ],
            'feed_3' => [
                'name' => 'Feed url',
                'type' => 'text',
            ],
            'feed_4' => [
                'name' => 'Feed url',
                'type' => 'text',
            ],
            'feed_5' => [
                'name' => 'Feed url',
                'type' => 'text',
            ],
            'feed_6' => [
                'name' => 'Feed url',
                'type' => 'text',
            ],
            'feed_7' => [
                'name' => 'Feed url',
                'type' => 'text',
            ],
            'feed_8' => [
                'name' => 'Feed url',
                'type' => 'text',
            ],
            'feed_9' => [
                'name' => 'Feed url',
                'type' => 'text',
            ],
            'feed_10' => [
                'name' => 'Feed url',
                'type' => 'text',
            ],
            'limit' => self::LIMIT,

            'dedup_exclude_host' => [
                'name' => 'Exclude URL host when de-duplicating',
                'type' => 'checkbox',
            ],
            'ignore_individual_feed_limit' => [
                'name' => 'Ignore the item limit for each individual feed.',
                'type' => 'checkbox',
            ],
        ],
    ];

    /**
     * TODO: Consider a strategy which produces a shorter feed url
     */
    public function collectData(): void
    {
        $limit = (int) ($this->getInput('limit') ?: 99);
        $excludeHost = $this->getInput('dedup_exclude_host');
        $ignoreIndividualFeedLimit = $this->getInput('ignore_individual_feed_limit');

        $feeds = [
            $this->getInput('feed_1'),
            $this->getInput('feed_2'),
            $this->getInput('feed_3'),
            $this->getInput('feed_4'),
            $this->getInput('feed_5'),
            $this->getInput('feed_6'),
            $this->getInput('feed_7'),
            $this->getInput('feed_8'),
            $this->getInput('feed_9'),
            $this->getInput('feed_10'),
        ];

        // Remove empty values
        $feeds = array_filter($feeds);

        foreach ($feeds as $feed) {
            if ($ignoreIndividualFeedLimit) {
                $this->collectExpandableDatas($feed, -1);
            } else {
                $this->collectExpandableDatas($feed, 10);
            }
        }

        if (! $this->items) {
            throw new Exception('Found zero items');
        }

        // Sort by timestamp, uri, title in descending order
        usort($this->items, function (array $a, array $b): int {
            $t1 = $a['timestamp'] ?? $a['uri'] ?? $a['title'];
            $t2 = $b['timestamp'] ?? $b['uri'] ?? $b['title'];
            return $t2 <=> $t1;
        });

        // Remove duplicates by url
        $items = [];
        foreach ($this->items as $item) {
            $url = Url::fromString($item['uri']);
            if ($excludeHost) {
                $key = $url->getPath() . $url->getQueryString();
            } else {
                $key = $url->normalize();
            }
            $items[$key] = $item;
        }
        $this->items = array_values($items);

        $items = [];
        // Remove duplicates by title
        foreach ($this->items as $item) {
            $items[$item['title']] = $item;
        }
        $this->items = array_values($items);

        $this->items = array_slice($this->items, 0, $limit);
    }

    public function getIcon(): string
    {
        return 'https://cdn.jsdelivr.net/npm/famfamfam-silk@1.0.0/dist/png/folder_feed.png';
    }

    public function getName(): string
    {
        return $this->getInput('feed_name') ?: 'FeedMerge';
    }
}
