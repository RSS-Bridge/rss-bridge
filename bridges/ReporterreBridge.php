<?php

/**
 * See https://reporterre.net/spip.php?page=backend-simple
 */
class ReporterreBridge extends BridgeAbstract
{
    const MAINTAINER = 'nyutag';

    const NAME = 'Reporterre';

    const URI = 'https://www.reporterre.net/';

    const DESCRIPTION = 'Returns the newest articles. See also their official feed https://reporterre.net/spip.php?page=backend-simple';

    public function collectData(): void
    {
        // $url = self::URI . 'spip.php?page=backend';
        $url = self::URI . 'spip.php?page=backend-simple';
        $html = getSimpleHTMLDOM($url);
        $limit = 0;

        foreach ($html->find('item') as $element) {
            if ($limit < 5) {
                $item = [];
                $item['title'] = html_entity_decode($element->find('title', 0)->plaintext);
                $item['timestamp'] = strtotime($element->find('dc:date', 0)->plaintext);
                $item['uri'] = $element->find('guid', 0)->innertext;
                // $item['content'] = html_entity_decode($this->extractContent($item['uri']));
                $item['content'] = htmlspecialchars_decode($element->find('description', 0)->plaintext);
                $this->items[] = $item;
                $limit++;
            }
        }
    }
}
