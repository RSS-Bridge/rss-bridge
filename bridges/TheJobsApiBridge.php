<?php

class TheJobsApiBridge extends BridgeAbstract
{
    const NAME = 'The Jobs API';
    const URI = 'https://thejobsapi.com/';
    const DESCRIPTION = 'Up to 100 matches from the free daily feed of 500 US jobs.';
    const MAINTAINER = 'codeser';
    const CACHE_TIMEOUT = 3600;
    const PARAMETERS = [[
        'title' => [
            'name' => 'Job title',
            'exampleValue' => 'engineer',
        ],
        'city' => [
            'name' => 'City',
        ],
        'remote' => [
            'name' => 'Remote only',
            'type' => 'checkbox',
        ],
    ]];

    public function collectData(): void
    {
        $params = ['limit' => 100];
        foreach (['title', 'city'] as $key) {
            $value = trim((string) $this->getInput($key));
            if ($value !== '') {
                $params[$key] = $value;
            }
        }
        if ($this->getInput('remote')) {
            $params['remote'] = 'true';
        }

        $url = 'https://api.thejobsapi.com/v1/demo/jobs?' . http_build_query($params);
        $data = json_decode(getContents($url), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data['jobs'] ?? null)) {
            throwServerException('Missing jobs in The Jobs API response');
        }

        foreach ($data['jobs'] as $job) {
            $scheme = parse_url($job['url'] ?? '', PHP_URL_SCHEME);
            if (empty($job['title']) || !in_array($scheme, ['https', 'http'], true)) {
                continue;
            }
            $locations = implode(', ', array_filter(array_column($job['locations'] ?? [], 'label')));
            $description = htmlspecialchars($job['description_text'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $this->items[] = [
                'uri' => $job['url'],
                'title' => $job['title'] . ($locations !== '' ? ' (' . $locations . ')' : ''),
                'author' => $job['organization'],
                'timestamp' => $job['posted_at'] ?? '',
                'content' => nl2br($description),
            ];
        }
    }
}
