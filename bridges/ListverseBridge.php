<?php

class ListverseBridge extends FeedExpander
{
    const MAINTAINER = 'IceWreck';

    const NAME = 'Listverse';

    const URI = 'https://listverse.com/';

    const CACHE_TIMEOUT = 3600;

    const DESCRIPTION = 'RSS feed for Listverse';

    public function collectData(): void
    {
        $this->collectExpandableDatas('https://listverse.com/feed/', 15);
    }

    protected function parseItem(array $item): array
    {
        $dom = getSimpleHTMLDOM($item['uri']);
        $article = $dom->find('#articlecontentonly', 0);
        $item['content'] = $article;
        return $item;
    }
}
