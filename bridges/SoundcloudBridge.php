<?php

class SoundCloudBridge extends BridgeAbstract
{
    const MAINTAINER = 'kranack, Roliga';

    const NAME = 'Soundcloud';

    const URI = 'https://soundcloud.com/';

    const CACHE_TIMEOUT = 600; // 10min
    const DESCRIPTION = 'Returns 10 newest music from user profile';

    const PARAMETERS = [[
        'u' => [
            'name' => 'username',
            'exampleValue' => 'thekidlaroi',
            'required' => true,
        ],
        't' => [
            'name' => 'Content',
            'type' => 'list',
            'defaultValue' => 'tracks',
            'values' => [
                'All (except likes)' => 'all',
                'Tracks' => 'tracks',
                'Albums' => 'albums',
                'Playlists' => 'playlists',
                'Reposts' => 'reposts',
                'Likes' => 'likes',
            ],
        ],
    ]];

    private string $apiUrl = 'https://api-v2.soundcloud.com/';

    // Without url=http, player URL returns a 404
    private string $playerUrl = 'https://w.soundcloud.com/player/?url=http';

    private string $widgetUrl = 'https://widget.sndcdn.com/';

    private ?string $feedTitle = null;

    private ?string $feedIcon = null;

    private string $clientIdRegex = '/client_id.*?"(.+?)"/';

    private string $widgetRegex = '/widget-.+?\.js/';

    public function collectData(): void
    {
        $res = $this->getUser($this->getInput('u'));

        $this->feedTitle = $res->username;
        $this->feedIcon = $res->avatar_url;

        $apiItems = $this->getUserItems($res->id, $this->getInput('t'))
            or throwServerException('No results for ' . $this->getInput('t'));

        $hasTrackObject = ['all', 'reposts', 'likes'];

        foreach ($apiItems->collection as $apiItem) {
            if (in_array($this->getInput('t'), $hasTrackObject)) {
                $apiItem = $apiItem->playlist ?? $apiItem->track;
            }

            $item = [];
            $item['author'] = $apiItem->user->username;
            $item['title'] = $apiItem->user->username . ' - ' . $apiItem->title;
            $item['timestamp'] = strtotime($apiItem->created_at);
            $description = nl2br($apiItem->description ?? '');

            $item['content'] = <<<HTML
				<p>{$description}</p>
HTML;

            if (isset($apiItem->tracks) && $apiItem->track_count > 0) {
                $list = $this->getTrackList($apiItem->tracks);

                $item['content'] .= <<<HTML
					<p><strong>Tracks ({$apiItem->track_count})</strong></p>
					{$list}
HTML;
            }

            $item['enclosures'][] = $apiItem->artwork_url;
            $item['id'] = $apiItem->permalink_url;
            $item['uri'] = $apiItem->permalink_url;
            $this->items[] = $item;

            if (count($this->items) >= 10) {
                break;
            }
        }
    }

    public function getIcon(): string
    {
        if ($this->feedIcon) {
            return $this->feedIcon;
        }

        return parent::getIcon();
    }

    public function getURI(): string
    {
        if ($this->getInput('u')) {
            return self::URI . $this->getInput('u') . '/' . $this->getInput('t');
        }

        return parent::getURI();
    }

    public function getName(): string
    {
        if ($this->feedTitle) {
            return $this->feedTitle . ' - ' . ucfirst($this->getInput('t')) . ' - ' . self::NAME;
        }

        return parent::getName();
    }

    private function getClientID(): string
    {
        $clientID = $this->cache->get('SoundCloudBridge_client_id');

        if (! $clientID) {
            return $this->refreshClientID();
        }
        return $clientID;
    }

    private function refreshClientID(): string
    {
        $playerHTML = getContents($this->playerUrl);

        // Extract widget JS filenames from player page
        if (preg_match_all($this->widgetRegex, $playerHTML, $matches) == false) {
            throwServerException('Unable to find widget JS URL.');
        }

        $clientID = '';

        // Loop widget js files and extract client ID
        foreach ($matches[0] as $widgetFile) {
            $widgetURL = $this->widgetUrl . $widgetFile;

            $widgetJS = getContents($widgetURL);

            if (preg_match($this->clientIdRegex, $widgetJS, $matches)) {
                $clientID = $matches[1];
                $this->cache->set('SoundCloudBridge_client_id', $clientID);
                return $clientID;
            }
        }

        throwServerException('Unable to find client ID.');
    }

    private function buildApiUrl(string $endpoint, array $parameters): string
    {
        return $this->apiUrl
            . $endpoint
            . '?'
            . http_build_query($parameters);
    }

    private function getUser(?string $username): mixed
    {
        $parameters = [
            'url' => self::URI . $username,
        ];

        return $this->getApi('resolve', $parameters);
    }

    private function getUserItems(int|string $userId, ?string $type): mixed
    {
        $parameters = [
            'limit' => 10,
        ];
        $endpoint = 'users/' . $userId . '/' . $type;

        if ($type === 'playlists') {
            $endpoint = 'users/' . $userId . '/playlists_without_albums';
        }

        if ($type === 'all') {
            $endpoint = 'stream/users/' . $userId;
        }

        if ($type === 'reposts') {
            $endpoint = 'stream/users/' . $userId . '/' . $type;
        }

        return $this->getApi($endpoint, $parameters);
    }

    /**
     * @param array<int|string> $parameters
     */
    private function getApi(string $endpoint, array $parameters): mixed
    {
        $parameters['client_id'] = $this->getClientID();
        $url = $this->buildApiUrl($endpoint, $parameters);

        try {
            return json_decode(getContents($url));
        } catch (Exception) {
            // Retry once with refreshed client ID
            $parameters['client_id'] = $this->refreshClientID();
            $url = $this->buildApiUrl($endpoint, $parameters);

            return json_decode(getContents($url));
        }
    }

    private function getTrackList(array $tracks): string
    {
        $trackids = '';

        foreach ($tracks as $track) {
            $trackids .= $track->id . ',';
        }

        $apiItems = $this->getApi(
            'tracks',
            [
                'ids' => $trackids,
            ]
        );

        $list = '';
        foreach ($apiItems as $track) {
            $list .= <<<HTML
				<li>{$track->user->username} — <a href="{$track->permalink_url}">{$track->title}</a></li>
HTML;
        }

        return <<<HTML
			<ul>{$list}</ul>
HTML;
    }
}
