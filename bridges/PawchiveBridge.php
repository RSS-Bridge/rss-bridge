<?php

class PawchiveBridge extends BridgeAbstract
{
    const NAME = 'Pawchive';
    const MAINTAINER = 'phantop';
    const URI = 'https://pawchive.pw/';
    const DESCRIPTION = 'Returns posts from Pawchive.';
    const PARAMETERS = [[
        'service' => [
            'name' => 'Content service',
            'type' => 'list',
            'defaultValue' => 'patreon',
            'values' => [
                'Patreon' => 'patreon',
                'Pixiv Fanbox' => 'fanbox',
                'SubscribeStar' => 'subscribestar',
            ],
        ],
        'user' => [
            'name' => 'User ID/Name',
            'exampleValue' => '9069743', # Thomas Joy
            'required' => true,
        ],
        'q' => [
            'name' => 'Search query',
            'exampleValue' => 'classic',
            'required' => false,
        ],
        'limit' => self::LIMIT,
    ]];

    private ?string $author = null;

    private function baseURI(): string
    {
        return parent::getURI();
    }

    private function getJson(string $endpoint): mixed
    {
        $api = $this->baseURI() . 'api/v1/' . $this->getInput('service');
        $header = [ 'Accept: text/css' ]; // Required by API

        $api_response = getContents("{$api}{$endpoint}", $header);
        return Json::decode($api_response);
    }

    public function collectData(): void
    {
        $user = '/user/' . $this->getInput('user');
        $profile = $this->getJson("{$user}/profile");
        $this->author = ucfirst($profile['name']);

        $json = $this->getJson("{$user}/posts?q=" . urlencode($this->getInput('q')));
        $posts = array_slice($json, 0, $this->getInput('limit'));

        foreach ($posts as $post) {
            $item = [
                'author' => $this->author,
                'categories' => $post['tags'],
                'content' => $post['content'],
                'timestamp' => strtotime($post['published']),
                'title' => $post['title'],
                'uid' => $post['id'],
                'uri' => $this->getURI() . '/post/' . $post['id'],
            ];

            $item['enclosures'] = [];
            if (array_key_exists('url', $post['embed'])) {
                $item['enclosures'][] = $post['embed']['url'];
            }
            if (array_key_exists('path', $post['file'])) {
                $post['attachments'][] = $post['file'];
            }
            foreach ($post['attachments'] as $file) {
                $item['enclosures'][] = $file['server'] . '/data' . $file['path'];
            }

            $this->items[] = $item;
        }
    }

    public function getName(): string
    {
        $name = parent::getName();
        if ($this->author !== null) {
            $name .= ' - ' . $this->author;
        }
        return $name;
    }

    public function getURI(): string
    {
        $service = $this->getInput('service');
        $user = $this->getInput('user');
        return $this->baseURI() . $service . '/user/' . $user;
    }
}
