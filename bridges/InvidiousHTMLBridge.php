<?php

declare(strict_types=1);

class InvidiousHTMLBridge extends BridgeAbstract
{
    const NAME = 'Invidious HTML Scraper';

    const URI = 'https://yewtu.be';

    const DESCRIPTION = 'Scrapes Invidious without relying on the Invidious RSS endpoint';

    const MAINTAINER = 'Avvyxx';

    const CACHE_TIMEOUT = 60 * 60 * 24; // 24 hours
    const PARAMETERS = [[
        'invidious' => [
            'name' => 'Invidious host',
            'required' => true,
            'exampleValue' => 'iv.domain.tld',
        ],
        'channel' => [
            'name' => 'Channel ID',
            'required' => true,
            'exampleValue' => 'UC7YOGHUfC1Tb6E4pudI9STA',
        ],
        'includedescription' => [
            'name' => 'Include description',
            'type' => 'checkbox',
            'title' => 'Include description',
        ],
        'includeshorts' => [
            'name' => 'Include shorts',
            'type' => 'checkbox',
            'title' => 'Include shorts',
        ],
        'max_releases' => [
            'name' => 'max. number of releases',
            'type' => 'number',
            'title' => 'Maximum number of releases to include. Same for both videos and shorts.',
            'exampleValue' => 5,
        ],
    ]];

    private array $video_info = [];

    public function collectData(): void
    {
        $this->collectFeedData('videos');

        if ($this->getInput('includeshorts')) {
            $this->collectFeedData('shorts');
        }
    }

    private function collectFeedData(string $feed_type): void
    {
        $max_releases = $this->getInput('max_releases');

        $html = $this->getFeedType($feed_type);

        $this->video_info['channel_name'] = $this->findVideoChannelName($html);

        $i = 0;
        foreach ($html->find('.pure-u-md-1-4') as $yt_item) {
            if ($max_releases == null || $i < $max_releases) {
                $this->collectVideoData($yt_item);
                ++$i;
            }
        }
    }

    private function getFeedType(string $feed_type): \simple_html_dom
    {
        $url = 'https://' . $this->getInput('invidious') . '/channel/' . $this->getInput('channel') . '/' . $feed_type;
        return getSimpleHTMLDOMCached($url);
    }

    private function collectVideoData(simple_html_dom_node $yt_item): void
    {
        $this->video_info['id'] = $this->findVideoID($yt_item);
        $this->video_info['title'] = $this->findVideoTitle($yt_item);
        $this->video_info['description'] = $this->findVideoDescription();
        $this->video_info['thumbnail_uri'] = $this->findVideoThumbnailURI($yt_item);
        $this->video_info['date-uploaded'] = $this->findVideoUploadDate($yt_item);

        $this->addItem();
    }

    private function addItem(): void
    {
        $item['uri'] = 'https://' . $this->getInput('invidious') . '/watch?v=' . $this->video_info['id'];
        $item['title'] = $this->video_info['title'];
        $item['timestamp'] = $this->video_info['date-uploaded'];
        $item['author'] = $this->video_info['channel_name'];
        $item['content'] = sprintf('<a href="%s"><img src="%s" /></a><br /><div>%s</div>', $item['uri'], $this->video_info['thumbnail_uri'], $this->video_info['description']);
        $item['uid'] = $this->video_info['id'];

        $this->items[] = $item;
    }

    private function findVideoID(simple_html_dom_node $yt_item): string
    {
        $href = $yt_item->getElementByTagName('a')->href;

        parse_str(parse_url($href, PHP_URL_QUERY), $params);

        return $params['v'];
    }

    private function findVideoTitle(simple_html_dom_node $yt_item): string
    {
        $a = $yt_item->getElementsByTagName('a')[1];
        $p = $a->firstChild();
        return $p->innertext;
    }

    private function findVideoDescription(): ?string
    {
        if (! $this->getInput('includedescription')) {
            return '';
        }
        $url = 'https://' . $this->getInput('invidious') . '/watch?v=' . $this->video_info['id'];
        $html = getSimpleHTMLDOMCached($url);
        $document_wrapper = $html->getElementById('descriptionWrapper');
        return $document_wrapper->innertext;
    }

    private function findVideoThumbnailURI(simple_html_dom_node $yt_item): string
    {
        $img = $yt_item->getElementByTagName('img');
        return 'https://' . $this->getInput('invidious') . $img->src;
    }

    private function findVideoChannelName(\simple_html_dom $html): ?string
    {
        $span = $html->find('span.channel-name', 0);
        return $span->innertext;
    }

    private function findVideoUploadDate(simple_html_dom_node $yt_item): string
    {
        $p = $yt_item->find('p.video-data', 0);
        return $this->parseRelativeTime($p->innertext);
    }

    private function parseRelativeTime(?string $relativeTime): string
    {
        $now = new DateTime();
        $relativeTime = trim($relativeTime);

        // Match pattern: "Shared X unit(s) ago"
        if (! preg_match('/shared\s+(\d+)\s+(second|minute|hour|day|week|month|year)s?\s+ago/i', $relativeTime, $matches)) {
            throw new InvalidArgumentException("Cannot parse: '{$relativeTime}'");
        }

        $value = (int) $matches[1];
        $unit = $matches[2];

        $intervalMap = [
            'second' => "PT{$value}S",
            'minute' => "PT{$value}M",
            'hour'   => "PT{$value}H",
            'day'    => "P{$value}D",
            'week'   => "P{$value}W",
            'month'  => "P{$value}M",
            'year'   => "P{$value}Y",
        ];

        $now->sub(new DateInterval($intervalMap[$unit]));

        return $now->format('Y-m-d H:i:s');
    }
}
