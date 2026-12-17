<?php

class BleepingComputerBridge extends FeedExpander
{
    const MAINTAINER = 'csisoap';

    const NAME = 'Bleeping Computer';

    const URI = 'https://www.bleepingcomputer.com/';

    const DESCRIPTION = 'Returns the newest articles.';

    public function collectData(): void
    {
        $feed = static::URI . 'feed/';
        $this->collectExpandableDatas($feed);
    }

    protected function parseItem(array $item): array
    {
        $article_html = getSimpleHTMLDOMCached($item['uri']);

        $article_content = $article_html->find('div.articleBody', 0)->innertext;
        $article_content = stripRecursiveHTMLSection($article_content, 'div', '<div class="cz-related-article-wrapp');
        $item['content'] = trim($article_content);

        return $item;
    }
}
