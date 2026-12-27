<?php

declare(strict_types=1);

class ContextDevBridge extends BridgeAbstract
{
    private const RESULT_LIMIT = 10;

    public const NAME = 'Context.dev Web Search';
    public const MAINTAINER = 'NDilanka';
    public const URI = 'https://www.context.dev/';
    public const DESCRIPTION = 'Follow up to ten web results for a query. Requires an operator API key and uses credits.';
    public const CACHE_TIMEOUT = 21600;
    public const CONFIGURATION = [
        'api_key' => ['required' => false],
    ];
    public const PARAMETERS = [[
        'q' => [
            'name' => 'Search query',
            'required' => true,
            'exampleValue' => 'orchard pollinators',
            'title' => 'Up to 500 characters. Each uncached search can use credits.',
        ],
    ]];

    public function getName(): string
    {
        $query = trim((string) $this->getInput('q'));
        return $query === '' ? self::NAME : self::NAME . ': ' . $query;
    }

    public function collectData(): void
    {
        $key = $this->getOption('api_key');
        if (! is_string($key) || trim($key) === '' || preg_match('/[\r\n]/', $key)) {
            throwServerException('Set [ContextDevBridge] api_key in config.ini.php to use this bridge.');
        }
        // getContents inherits the instance retry policy. A repeated POST could spend more credits.
        if (! in_array(Configuration::getConfig('http', 'retries'), [0, '0'], true)) {
            throwServerException('Context.dev requires [http] retries = 0 to prevent duplicate charges.');
        }
        $query = trim((string) $this->getInput('q'));
        if ($query === '' || ! mb_check_encoding($query, 'UTF-8') || mb_strlen($query, 'UTF-8') > 500) {
            throwClientException('Enter a UTF-8 search query of 1 to 500 characters.');
        }
        $headers = ['Authorization: Bearer ' . trim($key), 'Content-Type: application/json'];
        $options = [
            CURLOPT_POSTFIELDS => Json::encode(['query' => $query, 'limit' => self::RESULT_LIMIT]),
            CURLOPT_FOLLOWLOCATION => false,
        ];
        $body = $this->getContents('https://api.context.dev/v1/search', $headers, $options);
        try {
            $data = Json::decode($body);
        } catch (JsonException) {
            throwServerException('Context.dev returned invalid JSON.');
        }
        if (! is_array($data['results'] ?? null) || ! array_is_list($data['results'])) {
            throwServerException('Invalid Context.dev search response.');
        }
        $seen = [];
        foreach ($data['results'] as $result) {
            $url = $result['url'] ?? null;
            if (! is_string($url) || ! Url::validate($url) || preg_match('/[\s\p{Cc}]/u', $url) || isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $title = is_string($result['title'] ?? null) ? trim($result['title']) : '';
            $item = [
                'uri' => $url,
                'uid' => $url,
                'title' => $title === '' ? $url : $title,
                'content' => is_string($result['description'] ?? null) ? e($result['description']) : '',
            ];
            if (is_string($result['published_at'] ?? null)) {
                $item['timestamp'] = $result['published_at'];
            }
            $this->items[] = $item;
            if (count($seen) === self::RESULT_LIMIT) {
                break;
            }
        }
    }

    protected function getContents(string $url, #[SensitiveParameter] array $headers, array $options): string
    {
        return getContents($url, $headers, $options);
    }
}
