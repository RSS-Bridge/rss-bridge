<?php

class DepartementAllierBridge extends BridgeAbstract
{
    const NAME = 'Département de l’Allier';
    const URI = 'https://www.allier.fr/';
    const DESCRIPTION = 'Returns the latest news from the Département de l’Allier (France).';
    const CACHE_TIMEOUT = 3600; // 1h
    const MAINTAINER = 'quent1';

    public function getIcon(): string
    {
        return self::URI . 'images/GBI_ALLIER/favicon/apple-touch-icon.png';
    }

    public function collectData()
    {
        $html = getSimpleHTMLDOM(self::URI . '6-actualites.htm');

        foreach ($html->find('li.item') as $element) {
            if (($anchor = $element->find('a.cover', 0)) === null) {
                continue;
            }

            $item = [
                'uri' => urljoin(self::URI, $anchor->href),
                'title' => trim($anchor->plaintext),
            ];

            $date = $element->find('.date', 0);
            if ($date !== null && preg_match('/\d{2}\/\d{2}\/\d{4}/', $date->plaintext, $matches)) {
                $item['timestamp'] = DateTime::createFromFormat(
                    '!d/m/Y',
                    $matches[0],
                    new DateTimeZone('Europe/Paris')
                )->getTimestamp();
            }

            $content = '';

            if (($image = $element->find('.visuel img', 0)) !== null) {
                $imageUrl = urljoin(self::URI, $image->src);
                $item['enclosures'] = [$imageUrl];
                $content = '<img src="' . $imageUrl . '">';
            }

            if (($description = $element->find('.description', 0)) !== null && trim($description->innertext) !== '') {
                $content .= '<p>' . trim($description->innertext) . '</p>';
            }

            $item['content'] = $content . $this->getArticleContent($item['uri']);
            $this->items[] = $item;
        }
    }

    private function getArticleContent(string $uri): string
    {
        $detail = getSimpleHTMLDOMCached($uri);
        $detail = defaultLinkTo($detail, self::URI);

        $content = '';
        foreach ($detail->find('#contenu div.paragraphe.txt') as $paragraph) {
            $content .= $paragraph->innertext;
        }

        return $content;
    }
}
