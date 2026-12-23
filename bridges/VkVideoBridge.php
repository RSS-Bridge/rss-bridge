<?php

class VkVideoBridge extends BridgeAbstract
{
    const NAME = 'VK Video';

    const URI = 'https://vkvideo.ru';

    const DESCRIPTION = 'Returns videos from a VK Video channel or playlist';

    const MAINTAINER = 'anlar';

    const PARAMETERS = [
        'Channel' => [
            'u' => [
                'name' => 'Channel',
                'exampleValue' => '@thoisoi',
                'required' => true,
            ],
        ],
        'Playlist' => [
            'p' => [
                'name' => 'Playlist',
                'exampleValue' => '-142758151_-4',
                'required' => true,
            ],
        ],
    ];

    const TEST_DETECT_PARAMETERS = [
        'https://vkvideo.ru/@thoisoi' => [
            'context' => 'Channel',
            'u' => '@thoisoi',
        ],
        'https://vkvideo.ru/playlist/-142758151_-4' => [
            'context' => 'Playlist',
            'p' => '-142758151_-4',
        ],
        'https://open.spotify.com/playlist/37i9dQZF1DXcBWIGoYBM5M' => null,
        'https://vkvideo.ru/playlist/' => null,
    ];

    const CHANNEL_REGEX = '#vkvideo\.ru/(@[\w.]+)#';

    const PLAYLIST_REGEX = '#vkvideo\.ru/playlist/([\d_-]+)#';

    // vkvideo.ru serves fully rendered pages (with videos embedded as JSON-LD)
    // to search engine crawlers, so a Googlebot user agent is used to fetch them.
    const USER_AGENT = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

    private ?string $feedName = null;

    public function getURI(): string
    {
        if ($this->getInput('u')) {
            return self::URI . '/' . $this->extractChannelHandle($this->getInput('u'));
        }
        if ($this->getInput('p')) {
            return self::URI . '/playlist/' . $this->extractPlaylistId($this->getInput('p'));
        }
        return parent::getURI();
    }

    public function getName(): string
    {
        return $this->feedName ?: parent::getName();
    }

    public function detectParameters(string $url): ?array
    {
        if (preg_match(self::PLAYLIST_REGEX, $url, $matches)) {
            return [
                'context' => 'Playlist',
                'p' => $matches[1],
            ];
        }
        if (preg_match(self::CHANNEL_REGEX, $url, $matches)) {
            return [
                'context' => 'Channel',
                'u' => $matches[1],
            ];
        }
        return parent::detectParameters($url);
    }

    public function collectData(): void
    {
        $html = $this->fetchHtml($this->getURI());

        $gallery = $this->extractVideoGallery($html);
        if (! $gallery) {
            throwServerException('Could not find video data on the page');
        }

        if ($this->getInput('u')) {
            $this->feedName = isset($gallery['name']) ? html_entity_decode($gallery['name']) : null;
            $this->items = $this->collectChannelItems($gallery);
        } else {
            $this->feedName = $this->extractPageTitle($html);
            $this->items = $this->collectPlaylistItems($gallery, $html);
        }
    }

    /**
     * @param array<string, mixed> $gallery
     */
    private function collectChannelItems(array $gallery): array
    {
        $items = [];
        foreach ($gallery['video'] as $video) {
            $uri = $video['contentUrl'] ?? null;
            if (! $uri || isset($items[$uri])) {
                continue;
            }
            $items[$uri] = $this->buildItem($video, $uri);
        }

        usort($items, fn (array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']);

        return $items;
    }

    /**
     * @param array<string, mixed> $gallery
     */
    private function collectPlaylistItems(array $gallery, string $html): array
    {
        preg_match_all('#<a[^>]*href="([^"]+)"[^>]*data-video-thumb="true"#', $html, $matches);
        $hrefs = array_values(array_unique($matches[1]));

        $items = [];
        foreach ($gallery['video'] as $i => $video) {
            if (! isset($hrefs[$i])) {
                continue;
            }
            $uri = urljoin(self::URI, $hrefs[$i]);
            if (isset($items[$uri])) {
                continue;
            }
            $items[$uri] = $this->buildItem($video, $uri);
        }

        return array_values($items);
    }

    /**
     * @param array<string, mixed> $video
     */
    private function buildItem(array $video, string $uri): array
    {
        $title = html_entity_decode($video['name'] ?? 'Untitled');
        $thumbnail = $video['thumbnailUrl'] ?? null;
        // Channel videos have both dates, playlist videos only uploadDate
        $date = $video['datePublished'] ?? $video['uploadDate'] ?? null;

        $content = '';
        if ($thumbnail) {
            $content .= '<p><a href="' . e($uri) . '"><img src="' . e($thumbnail) . '"></a></p>';
        }

        $stats = [];
        $duration = $this->formatDuration($video['duration'] ?? '');
        if ($duration) {
            $stats[] = 'Duration: ' . $duration;
        }
        $views = $this->extractViewCount($video);
        if ($views !== null) {
            $stats[] = 'Views: ' . number_format($views, 0, '.', ' ');
        }
        if ($stats !== []) {
            $content .= '<p>' . implode(' | ', $stats) . '</p>';
        }

        if (! empty($video['description'])) {
            $content .= '<p>' . $video['description'] . '</p>';
        }

        $item = [
            'uri' => $uri,
            'title' => $title,
            'timestamp' => $date ? strtotime($date) : null,
            'content' => $content ?: e($title),
        ];
        if (isset($video['author']['name'])) {
            $item['author'] = html_entity_decode($video['author']['name']);
        }
        if ($thumbnail) {
            $item['enclosures'] = [$thumbnail];
        }

        return $item;
    }

    /**
     * Converts an ISO 8601 duration like PT1H17M47S to 1:17:47
     */
    private function formatDuration(string $duration): ?string
    {
        if (! preg_match('#^PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$#', $duration, $matches) || $duration === 'PT') {
            return null;
        }
        $hours = (int) ($matches[1] ?? 0);
        $minutes = (int) ($matches[2] ?? 0);
        $seconds = (int) ($matches[3] ?? 0);
        if ($hours) {
            return sprintf('%d:%02d:%02d', $hours, $minutes, $seconds);
        }
        return sprintf('%d:%02d', $minutes, $seconds);
    }

    /**
     * @param array<string, mixed> $video
     */
    private function extractViewCount(array $video): ?int
    {
        $statistics = $video['interactionStatistic'] ?? [];
        if (! is_array($statistics)) {
            return null;
        }
        if (isset($statistics['@type'])) {
            $statistics = [$statistics];
        }
        foreach ($statistics as $statistic) {
            if (! is_array($statistic)) {
                continue;
            }
            if (str_ends_with($statistic['interactionType'] ?? '', 'WatchAction') && isset($statistic['userInteractionCount'])) {
                return (int) $statistic['userInteractionCount'];
            }
        }
        return null;
    }

    private function fetchHtml(string $url): string
    {
        $html = getContents($url, [], [
            CURLOPT_USERAGENT => self::USER_AGENT,
        ]);
        if (! preg_match('//u', $html)) {
            $html = iconv('windows-1251', 'UTF-8//IGNORE', $html);
        }
        return $html;
    }

    private function extractVideoGallery(string $html): ?array
    {
        if (! preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches)) {
            return null;
        }
        foreach ($matches[1] as $json) {
            $data = json_decode($json, true);
            if (($data['@type'] ?? null) === 'VideoGallery' && ! empty($data['video'])) {
                return $data;
            }
        }
        return null;
    }

    private function extractPageTitle(string $html): ?string
    {
        if (preg_match('#<h1[^>]*>([^<]+)#', $html, $matches)) {
            return trim(html_entity_decode($matches[1]));
        }
        return null;
    }

    private function extractChannelHandle(string $input): string
    {
        if (preg_match(self::CHANNEL_REGEX, $input, $matches)) {
            return $matches[1];
        }
        $input = trim($input);
        return str_starts_with($input, '@') ? $input : '@' . $input;
    }

    private function extractPlaylistId(string $input): string
    {
        if (preg_match(self::PLAYLIST_REGEX, $input, $matches)) {
            return $matches[1];
        }
        return trim($input);
    }
}
