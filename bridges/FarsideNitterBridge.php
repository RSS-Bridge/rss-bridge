<?php

class FarsideNitterBridge extends FeedExpander
{
    const NAME = 'Farside Nitter';

    const DESCRIPTION = "Returns an user's recent tweets";

    const URI = 'https://farside.link/nitter/';

    const HOST = 'https://twitter.com/';

    const MAX_RETRIES = 3;

    const PARAMETERS = [
        [
            'username' => [
                'name' => 'username',
                'required' => true,
                'exampleValue' => 'NASA',
            ],
            'noreply' => [
                'name' => 'Without replies',
                'type' => 'checkbox',
                'title' => 'Only return initial tweets',
            ],
            'noretweet' => [
                'name' => 'Without retweets',
                'required' => false,
                'type' => 'checkbox',
                'title' => 'Hide retweets',
            ],
            'linkbacktotwitter' => [
                'name' => 'Link back to twitter',
                'required' => false,
                'type' => 'checkbox',
                'title' => 'Rewrite links back to twitter.com',
            ],
        ],
    ];

    public function detectParameters(string $url): ?array
    {
        if (preg_match('/^(https?:\/\/)?(www\.)?(nitter\.net|twitter\.com)\/([^\/?\n]+)/', $url, $matches) > 0) {
            return [
                'username' => $matches[4],
                'noreply' => true,
                'noretweet' => true,
                'linkbacktotwitter' => true,
            ];
        }
        return null;
    }

    public function collectData(): void
    {
        $this->getRSS();
    }

    private function getRSS(int $attempt = 0): void
    {
        try {
            $this->collectExpandableDatas(self::URI . $this->getInput('username') . '/rss');
        } catch (\Exception $e) {
            if ($attempt >= self::MAX_RETRIES) {
                throw $e;
            }
            $this->getRSS($attempt++);
        }
    }

    protected function parseItem(array $item): ?array
    {
        if ($this->getInput('noreply') && str_starts_with($item['title'], 'R to ')) {
            return null;
        }
        if ($this->getInput('noretweet') && str_starts_with($item['title'], 'RT by ')) {
            return null;
        }
        $item['title'] = truncate($item['title']);
        if (preg_match('/(\/status\/.+)/', $item['uri'], $matches) > 0) {
            if ($this->getInput('linkbacktotwitter')) {
                $item['uri'] = self::HOST . $this->getInput('username') . $matches[1];
            } else {
                $item['uri'] = self::URI . $this->getInput('username') . $matches[1];
            }
        }
        return $item;
    }

    public function getName(): string
    {
        if (preg_match('/(.+) \//', parent::getName(), $matches) > 0) {
            return $matches[1];
        }
        return parent::getName();
    }

    public function getURI(): string
    {
        if ($this->getInput('linkbacktotwitter')) {
            return self::HOST . $this->getInput('username');
        }
        return self::URI . $this->getInput('username');
    }
}
