<?php

declare(strict_types=1);

class MoulinsCommunauteBridge extends BridgeAbstract
{
    const NAME = 'Moulins Communauté';
    const URI = 'https://www.agglo-moulins.fr/';
    const DESCRIPTION = 'Returns the latest news from Moulins Communauté (communauté d\'agglomération of Moulins, France).';
    const CACHE_TIMEOUT = 3600; // 1h
    const MAINTAINER = 'quent1';

    public function getIcon()
    {
        return self::URI . 'fileadmin/templates/agglo/favicon.png';
    }

    public function collectData()
    {
        // We load the news from the same AJAX endpoint the frontend use
        $data = json_decode(getContents(self::URI . 'actualites.html?' . http_build_query([
            'tx_cimsearch_displayresult' => [
                'action' => 'loading',
                'controller' => 'Search',
                'format' => 'html',
            ],
        ]), ['X-Requested-With: XMLHttpRequest'], [CURLOPT_POSTFIELDS => '']));

        $timestamps = [];
        foreach ($data->results->response->docs as $doc) {
            $timestamps[$doc->uid] = $doc->datetime;
        }

        $html = defaultLinkTo(str_get_html($data->content), self::URI);
        foreach ($html->find('li.list_item') as $element) {
            $anchor = $element->find('a', 0);
            if ($anchor === null) {
                continue;
            }

            $item = [
                'uri' => $anchor->href,
                'title' => trim($element->find('span.titre_actu', 0)->plaintext),
            ];

            if (preg_match('/-(\d+)\.html$/', $item['uri'], $matches)) {
                $item['uid'] = $matches[1];

                if (isset($timestamps[$matches[1]])) {
                    $item['timestamp'] = $timestamps[$matches[1]];
                }
            }

            $content = '';

            $image = $element->find('img', 0);
            if ($image !== null) {
                $item['enclosures'] = [$image->src];
                $content = '<img src="' . $image->src . '">';
            }

            $description = $element->find('span.descr', 0);
            if ($description !== null && trim($description->plaintext) !== '') {
                $content .= '<p>' . trim($description->plaintext) . '</p>';
            }

            $item['content'] = $content;
            $this->items[] = $item;
        }
    }
}
