<?php

class FunkBridge extends BridgeAbstract
{
    const MAINTAINER = 'µKöff';

    const NAME = 'Funk';

    const URI = 'https://www.funk.net/';

    const DESCRIPTION = 'Videos per channel of German public video-on-demand service Funk';

    const PARAMETERS = [
        'Channel' => [
            'channel' => [
                'name' => 'Slug',
                'type' => 'text',
                'required' => true,
                'exampleValue' => 'game-two-856',
            ],
            'max' => [
                'name' => 'Maximum',
                'type' => 'number',
                'defaultValue' => '-1',
            ],
        ],
    ];

    public function collectData(): void
    {
        switch ($this->queriedContext) {
            case 'Channel':
                $url = static::URI . 'data/videos/byChannelAlias/' . $this->getInput('channel') . '/';
                if (! empty($this->getInput('max')) && $this->getInput('max') >= 0) {
                    $url .= '?size=' . $this->getInput('max');
                }

                $jsonString = getContents($url);
                $json = json_decode($jsonString, true);

                foreach ($json['list'] as $element) {
                    $this->items[] = $this->collectArticle($element);
                }
                break;
            default:
                throwServerException('Unknown context!');
        }
    }

    /**
     * @param array<string, mixed> $element
     * @return array<string, mixed>
     */
    private function collectArticle(array $element): array
    {
        return [
            'uri' => static::URI . 'channel/' . $element['channelAlias'] . '/' . $element['alias'],
            'title' => $element['title'],
            'timestamp' => $element['publicationDate'],
            'author' => str_replace('-' . $element['channelId'], '', $element['channelAlias']),
            'content' => $element['shortDescription'],
            'enclosures' => [
                'https://www.funk.net/api/v4.0/thumbnails/' . $element['imageLandscape'],
            ],
            'uid' => $element['entityId'],
        ];
    }

    public function detectParameters(string $url): ?array
    {
        $regex = '/^https?:\/\/(?:www\.)?funk\.net\/channel\/([^\/]+).*$/';
        if (preg_match($regex, $url, $urlMatches) > 0) {
            return [
                'context' => 'Channel',
                'channel' => $urlMatches[1],
            ];
        }
        return null;
    }

    public function getIcon(): string
    {
        return 'https://www.funk.net/img/favicons/favicon-192x192.png';
    }

    public function getName(): string
    {
        if ($this->queriedContext == 'Channel') {
            if (! empty($this->getInput('channel'))) {
                return $this->getInput('channel');
            }
        }
        return parent::getName();
    }
}
