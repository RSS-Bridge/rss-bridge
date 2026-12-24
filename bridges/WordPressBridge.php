<?php

class WordPressBridge extends FeedExpander
{
    const NAME = 'Wordpress';

    const URI = 'https://wordpress.org/';

    const DESCRIPTION = 'Returns the newest full posts of a WordPress powered website';

    const MAINTAINER = 'ORelio';

    const PARAMETERS = [[
        'url' => [
            'name' => 'Blog URL',
            'exampleValue' => 'https://wordpress.org/',
            'required' => true,
        ],
        'limit' => self::LIMIT,
        'content-selector' => [
            'name' => 'Content Selector (Optional - Advanced users)',
            'exampleValue' => '.custom-article-class',
        ],
    ]];

    public function collectData(): void
    {
        $limit = $this->getInput('limit') ?? 10;
        if ($this->getInput('url') && ! str_starts_with($this->getInput('url'), 'http')) {
            // just in case someone find a way to access local files by playing with the url
            throwClientException('The url parameter must either refer to http or https protocol.');
        }
        try {
            $this->collectExpandableDatas($this->getURI() . '/feed/atom/', $limit);
        } catch (Exception) {
            $this->collectExpandableDatas($this->getURI() . '/?feed=atom', $limit);
        }
    }

    protected function parseItem(array $item): array
    {
        $dom = getSimpleHTMLDOMCached($item['uri']);

        // Find article body
        $article = null;
        switch (true) {
            case ! empty($this->getInput('content-selector')):
                // custom contect selector (manually specified by user)
                $article = $dom->find($this->getInput('content-selector'), 0);
                break;
            case $dom->find('[itemprop=articleBody]', 0) !== null:
                // highest priority content div (used for SEO)
                $article = $dom->find('[itemprop=articleBody]', 0);
                break;
            case $dom->find('.article-content', 0) !== null:
                // more precise than article when present
                $article = $dom->find('.article-content', 0);
                break;
            case $dom->find('article', 0) !== null:
                // most common content div
                $article = $dom->find('article', 0);
                break;
            case $dom->find('.single-content', 0) !== null:
                // another common content div
                $article = $dom->find('.single-content', 0);
                break;
            case $dom->find('.post-content', 0) !== null:
                // another common content div
                $article = $dom->find('.post-content', 0);
                break;
            case $dom->find('.post', 0) !== null:
                // for old WordPress themes without HTML5
                $article = $dom->find('.post', 0);
                break;
        }

        // Remove duplicate title from content
        foreach ($article->find('h1') as $title) {
            if (trim(html_entity_decode($title->plaintext)) == $item['title']) {
                $title->outertext = '';
            }
        }

        // Find article main image
        $article = convertLazyLoading($article);
        $article_image = $dom->find('img.wp-post-image', 0);
        if (! empty($item['content']) && (! is_object($article_image) || empty($article_image->src))) {
            $article_image = str_get_html($item['content'])->find('img.wp-post-image', 0);
        }
        if (is_object($article_image) && ! empty($article_image->src)) {
            $article_image = $article_image->src;
            $mime_type = parse_mime_type($article_image);
            if (! str_contains($mime_type, 'image')) {
                $article_image .= '#.image'; // force image
            }
            if (empty($item['enclosures'])) {
                $item['enclosures'] = [$article_image];
            } else {
                $item['enclosures'] = array_merge($item['enclosures'], (array) $article_image);
            }
        }

        // Unwrap images figures
        foreach ($article->find('figure.wp-block-image') as $figure) {
            $figure->outertext = $figure->innertext;
        }

        if ($article !== null) {
            $item['content'] = $this->cleanContent($article->innertext);
            $item['content'] = defaultLinkTo($item['content'], $item['uri']);
        }

        return $item;
    }

    private function cleanContent(?string $content): ?string
    {
        $content = stripWithDelimiters($content, '<script', '</script>');
        $content = preg_replace('/<div class="wpa".*/', '', $content);
        return preg_replace('/<form.*\/form>/', '', $content);
    }

    public function getURI(): string
    {
        $url = $this->getInput('url');
        if (empty($url)) {
            $url = parent::getURI();
        }
        return $url;
    }
}
