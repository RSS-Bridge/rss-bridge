<?php

declare(strict_types=1);

class TensorustBridge extends BridgeAbstract
{
    const NAME = 'Tensorust';
    const URI = 'https://tools.tensorust.com/';
    const MAINTAINER = 'Mattbusel';
    const DESCRIPTION = 'Public post metrics or job listings. Refreshing sends the selected username or search to Tensorust. No account or API key required.';

    const PARAMETERS = [
        'Instagram post metrics' => [
            'username' => [
                'name' => 'Public Instagram username',
                'required' => true,
                'exampleValue' => 'nasa',
            ],
        ],
        'LinkedIn job listings' => [
            'keywords' => [
                'name' => 'Job keywords',
                'required' => true,
                'exampleValue' => 'software engineer',
            ],
            'location' => [
                'name' => 'Location',
                'required' => true,
                'exampleValue' => 'United States',
            ],
        ],
    ];

    public function getName(): string
    {
        if ($this->getInput('username') !== null) {
            return 'Instagram metrics for @' . $this->username();
        }
        if ($this->getInput('keywords') !== null) {
            return 'LinkedIn jobs for ' . $this->getInput('keywords') . ' in ' . $this->getInput('location');
        }
        return self::NAME;
    }

    public function getURI(): string
    {
        if ($this->getInput('username') !== null) {
            return self::URI . 'instagram-posts?channel=rssbridge#target=' . rawurlencode($this->username());
        }
        if ($this->getInput('keywords') !== null) {
            return self::URI . 'linkedin-jobs?channel=rssbridge#' . http_build_query($this->jobSearch(), '', '&', PHP_QUERY_RFC3986);
        }
        return self::URI;
    }

    public function collectData(): void
    {
        if ($this->getInput('username') !== null) {
            $this->collectPosts();
        } else {
            $this->collectJobs();
        }
    }

    private function username(): string
    {
        return strtolower(ltrim(trim((string)$this->getInput('username')), '@'));
    }

    /**
     * @return array<string, string>
     */
    private function jobSearch(): array
    {
        return [
            'keywords' => trim((string)$this->getInput('keywords')),
            'location' => trim((string)$this->getInput('location')),
        ];
    }

    private function lookup(string $product, array $body): array
    {
        $response = getContents(
            self::URI . 'api/' . $product . '?channel=rssbridge',
            ['Content-Type: application/json', 'Accept: application/json'],
            [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR),
                CURLOPT_FOLLOWLOCATION => false,
            ]
        );
        $result = json_decode($response, true);
        if (! is_array($result)) {
            throwServerException('Invalid public lookup response');
        }
        return $result;
    }

    private function collectPosts(): void
    {
        $username = $this->username();
        if (! preg_match('/^(?!\.)(?!.*\.\.)[a-z0-9._]{1,30}(?<!\.)$/D', $username)) {
            throwClientException('Enter a public Instagram username without the profile URL');
        }
        $response = $this->lookup('instagram-posts', ['targets' => [$username], 'premium' => false]);
        $group = $response['groups'][0] ?? [];
        if (($group['profile'] ?? '') !== '@' . $username || ! is_array($group['posts'] ?? null)) {
            throwServerException('Missing public profile data');
        }
        if (! in_array($group['status'] ?? '', ['ok', 'no_posts'], true)) {
            throwServerException('Public posts are unavailable. Check profile visibility or retry later.');
        }
        foreach ($group['posts'] as $post) {
            if (! preg_match('~^https://www\.instagram\.com/p/([A-Za-z0-9_-]{5,32})/$~D', $post['url'] ?? '', $match)) {
                continue;
            }
            $metrics = [];
            foreach (['likes', 'comments'] as $key) {
                $value = $post[$key] ?? null;
                $metrics[] = ucfirst($key) . ': ' . (is_int($value) && $value >= 0 ? $value : 'unavailable');
            }
            $item = [
                'uri' => $post['url'],
                'title' => '@' . $username . ' · ' . $match[1],
                'content' => implode('<br>', $metrics),
            ];
            if (! empty($post['date']) && ($date = strtotime($post['date'])) !== false) {
                $item['timestamp'] = $date;
            }
            $this->items[] = $item;
        }
    }

    private function collectJobs(): void
    {
        $search = $this->jobSearch();
        foreach ($search as $value) {
            if ($value === '' || mb_strlen($value) > 100 || preg_match('/[\x00-\x1f]/', $value)) {
                throwClientException('Enter keywords and a location of up to 100 characters each');
            }
        }
        $response = $this->lookup('linkedin-jobs', ['source' => 'public', 'queries' => [$search], 'paid' => false]);
        if (! is_array($response['jobs'] ?? null) || (! $response['jobs'] && ! empty($response['warnings']))) {
            throwServerException('No usable public listings. Check the search or retry later.');
        }
        foreach ($response['jobs'] as $job) {
            if (! preg_match('/^[0-9]{5,18}$/D', (string) ($job['jobId'] ?? '')) || empty($job['title'])) {
                continue;
            }
            $details = [];
            foreach (['companyName' => 'Company', 'location' => 'Location', 'salary' => 'Posted pay'] as $field => $label) {
                if (! empty($job[$field])) {
                    $details[] = $label . ': ' . htmlspecialchars($job[$field], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                }
            }
            $item = [
                'uri' => 'https://www.linkedin.com/jobs/view/' . $job['jobId'] . '/',
                'title' => $job['title'],
                'content' => implode('<br>', $details),
            ];
            $posted = $job['postedDate'] ?? '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $posted) && ($date = strtotime($posted . ' UTC')) !== false) {
                $item['timestamp'] = $date;
            }
            $this->items[] = $item;
        }
    }
}
