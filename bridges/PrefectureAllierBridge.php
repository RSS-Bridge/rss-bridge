<?php

declare(strict_types=1);

class PrefectureAllierBridge extends BridgeAbstract
{
    const NAME = 'Préfecture de l’Allier';
    const URI = 'https://www.allier.gouv.fr/';
    const DESCRIPTION = 'Returns the latest news from the Préfet(e) of the Allier department (France).';
    const MAINTAINER = 'quent1';
    const CACHE_TIMEOUT = 3600; // 1h

    public function getIcon(): string
    {
        return self::URI . 'extension/ide/design/ide_dsfr_design/images/favicon/favicon.svg';
    }

    public function collectData()
    {
        $html = getSimpleHTMLDOM(self::URI . 'Actualites/Actualites');

        $cards = $html->find('.fr-card--horizontal');
        if ($cards === []) {
            throwServerException('Unable to find the news list');
        }

        foreach ($cards as $card) {
            $link = $card->find('.fr-card__link', 0);
            if ($link === null) {
                continue;
            }

            $item = [
                'uri' => urljoin(self::URI, $link->href),
                'title' => trim($link->plaintext),
            ];

            $date = $card->find('.fr-card__detail', 0);
            if ($date !== null && preg_match('/\d{2}\/\d{2}\/\d{4}/', $date->plaintext, $matches)) {
                $item['timestamp'] = DateTime::createFromFormat(
                    '!d/m/Y',
                    $matches[0],
                    new DateTimeZone('Europe/Paris')
                )->getTimestamp();
            }

            $image = $card->find('img', 0);
            if ($image !== null) {
                $item['enclosures'] = [urljoin(self::URI, $image->src)];
            }

            $item['content'] = $this->getArticleContent($item['uri']);
            $this->items[] = $item;
        }
    }

    private function getArticleContent(string $uri): string
    {
        try {
            $dom = getSimpleHTMLDOMCached($uri);
        } catch (\Exception $e) {
            return '';
        }

        $column = $dom->find('#main .fr-col-md-8', 0);
        if ($column === null) {
            return '';
        }

        foreach ($column->find('h1, .fr-tag') as $node) {
            $node->outertext = '';
        }

        return trim((string)defaultLinkTo(sanitize($column->innertext), $uri)->innertext);
    }
}
