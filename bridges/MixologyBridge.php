<?php

class MixologyBridge extends FeedExpander
{
    const MAINTAINER = 'swofl';

    const NAME = 'Mixology';

    const URI = 'https://www.mixology.eu';

    const CACHE_TIMEOUT = 6 * 60 * 60; // 6h
    const DESCRIPTION = 'Get latest blog posts from Mixology';

    const PARAMETERS = [[
        'limit' => self::LIMIT,
    ]];

    const FEED_URI = self::URI . '/rss.xml';

    public function collectData(): void
    {
        $limit = $this->getInput('limit') ?? 10;
        $this->collectExpandableDatas(self::FEED_URI, $limit);
    }

    /**
     * @param array<string, mixed> $item
     */
    protected function parseItem(array $item): array
    {
        $html = str_get_html($item['content']);
        if (! $html) {
            return $item;
        }

        $item['uid'] = hash('sha256', $item['title']);

        $banner = $html->find('.field--name-field-banner', 0);
        if ($banner) {
            $banner->remove();
        }

        $image = $html->find('.field--name-field-beitrag-alt-bild img', 0);
        if ($image) {
            $item['enclosures'] = [$image->src];
        }

        unset($item['author']);
        $author = $html->find('.field--name-field-autor a', 0);
        if ($author) {
            $item['author'] = trim($author->plaintext);
        }

        $time = $html->find('.field--name-created time', 0);
        if ($time && $time->datetime) {
            $timestamp = strtotime($time->datetime);
            if ($timestamp !== false) {
                $item['timestamp'] = $timestamp;
            }
        }

        $categories = [];
        foreach ($html->find('.field--name-field-kategorie a') as $category) {
            $categories[] = trim($category->plaintext);
        }
        foreach ($html->find('.field--name-field-schlagworte a') as $tag) {
            $categories[] = trim($tag->plaintext);
        }
        $item['categories'] = array_values(array_unique(array_filter($categories)));

        $body = $html->find('.field--name-body', 0);
        if ($body) {
            $content = sanitize(
                $body->innertext,
                ['script', 'iframe', 'input', 'form'],
                ['title', 'href', 'src', 'alt']
            );
            $content = defaultLinkTo($content, self::URI);
            $item['content'] = (string) $content;
        }

        if (isset($item['enclosures'][0])) {
            $item['content'] = '<img src="' . $item['enclosures'][0] . '"/>' . ($item['content'] ?? '');
        }

        return $item;
    }
}
