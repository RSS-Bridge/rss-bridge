<?php

class KoreusBridge extends FeedExpander
{
    const MAINTAINER = 'pit-fgfjiudghdf';

    const NAME = 'Koreus';

    const URI = 'https://www.koreus.com/';

    const DESCRIPTION = 'Returns the newest posts from Koreus (full text)';

    protected function parseItem(array $item): array
    {
        $html = getSimpleHTMLDOMCached($item['uri']);
        $text = $html->find('p.itemText', 0)->innertext;
        $item['content'] = mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');

        return $item;
    }

    public function collectData(): void
    {
        $this->collectExpandableDatas('https://feeds.feedburner.com/Koreus-articles');
    }
}
