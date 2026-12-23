<?php

class FolhaDeSaoPauloBridge extends FeedExpander
{
    const MAINTAINER = 'somini';

    const NAME = 'Folha de São Paulo';

    const URI = 'https://www1.folha.uol.com.br';

    const DESCRIPTION = 'Returns the newest posts from Folha de São Paulo (full text)';

    const PARAMETERS = [
        [
            'feed' => [
                'name' => 'Feed sub-URL',
                'type' => 'text',
                'required' => true,
                'title' => 'Select the sub-feed (see https://www1.folha.uol.com.br/feed/)',
                'exampleValue' => 'emcimadahora/rss091.xml',
            ],
            'amount' => [
                'name' => 'Amount of items to fetch',
                'type' => 'number',
                'defaultValue' => 15,
            ],
            'deep_crawl' => [
                'name' => 'Deep Crawl',
                'description' => 'Crawl each item "deeply", that is, return the article contents',
                'type' => 'checkbox',
                'defaultValue' => true,
            ],
        ],
    ];

    protected function parseItem(array $item): array
    {
        // Feed links lead through redir.folha.com.br, the article's own address follows the asterisk
        $item['uri'] = explode('*', $item['uri'], 2)[1] ?? $item['uri'];

        if ($this->getInput('deep_crawl')) {
            // Older entries have an http address, which redirects to https
            $articleHTMLContent = getSimpleHTMLDOMCached(str_replace('http://', 'https://', $item['uri']));
            foreach ($articleHTMLContent->find('div.c-news__body .is-hidden') as $toRemove) {
                $toRemove->innertext = '';
            }
            $item_content = $articleHTMLContent->find('div.c-news__body', 0);
            if ($item_content) {
                $text = $item_content->innertext;
                $text = strip_tags($text, '<p><b><a><blockquote><figure><figcaption><img><strong><em><ul><li>');
                $item['content'] = $text;
            }
        }

        return $item;
    }

    public function collectData(): void
    {
        $feed_input = $this->getInput('feed');
        if (str_starts_with($feed_input, self::URI)) {
            $feed_url = $feed_input;
        } else {
            /* TODO: prepend `/` if missing */
            $feed_url = self::URI . '/' . $this->getInput('feed');
        }
        $limit = $this->getInput('amount');
        $this->collectExpandableDatas($feed_url, $limit);
    }
}
