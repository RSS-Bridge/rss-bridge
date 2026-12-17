<?php

declare(strict_types=1);

class VilleMoulinsBridge extends BridgeAbstract
{
    const NAME = 'Ville de Moulins';
    const URI = 'https://www.ville-moulins.fr/';
    const DESCRIPTION = 'Returns the latest news from the city of Moulins (France).';
    const MAINTAINER = 'quent1';
    const CACHE_TIMEOUT = 3600; // 1h

    public function getIcon()
    {
        return self::URI . 'fileadmin/templates/moulins/img/favicon.png';
    }

    public function collectData()
    {
        $html = getContents(self::URI . 'fr/actualites.html');

        // The news list contains parasite closing tags, making the DOM parser discard everything after the first one.
        $dom = str_get_html(str_replace('</body></html>', '', $html));

        $articles = $dom instanceof simple_html_dom ? $dom->find('#liste_resultats .news-list-item') : [];
        if ($articles === []) {
            throw new \Exception('Unable to find the news list');
        }

        foreach ($articles as $article) {
            $uri = urljoin(self::URI, $article->find('a', 0)->href);

            try {
                $item = $this->collectArticleData($uri);
            } catch (\Exception $e) {
                // Fall back to the truncated data available in the list
                $item = [
                    'uri' => $uri,
                    'title' => trim($article->find('.titre', 0)->plaintext),
                ];
            }

            $this->items[] = $item;
        }
    }

    /**
     * @throws Exception
     */
    private function collectArticleData(string $uri): array
    {
        $dom = getSimpleHTMLDOMCached($uri);

        $title = $dom->find('#titre_page h1', 0);
        $article = $dom->find('div.news-single', 0);
        if ($title === null || $article === null) {
            throw new \Exception('Unable to parse the article at ' . $uri);
        }

        $item = [
            'uri' => $uri,
            'title' => trim($title->plaintext),
        ];

        $image = $dom->find('.slider_detail img', 0);
        if ($image !== null) {
            $item['enclosures'] = [urljoin(self::URI, $image->src)];
        }

        $content = '';

        $teaser = $dom->find('.prog_desc', 0);
        if ($teaser !== null) {
            $content = trim($teaser->innertext);
        }

        foreach ($article->children() as $element) {
            if (in_array($element->tag, ['div', 'script', 'comment'], true)) {
                continue;
            }

            $content .= $element->outertext;
        }

        if ($content !== '') {
            $item['content'] = defaultLinkTo($content, self::URI);
        }

        return $item;
    }
}
