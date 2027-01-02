<?php

class OpenwhydBridge extends BridgeAbstract
{
    const MAINTAINER = 'kranack';

    const NAME = 'Openwhyd';

    const URI = 'https://openwhyd.org';

    const CACHE_TIMEOUT = 600; // 10min
    const DESCRIPTION = 'Returns 10 newest music from user profile';

    const PARAMETERS = [[
        'u' => [
            'name' => 'username/id',
            'exampleValue' => '5247f0267e91c862b2b052d0',
            'required' => true,
        ],
    ]];

    private ?string $userName = '';

    public function getIcon(): string
    {
        return self::URI . '/images/favicon.ico';
    }

    public function collectData(): void
    {
        if (strlen(preg_replace('/[^0-9a-f]/', '', $this->getInput('u'))) === 24) {
            // is input the userid ?
            $html = $this->getProfile(
                self::URI . '/u/' . preg_replace('/[^0-9a-f]/', '', $this->getInput('u'))
            );
        } else { // input may be the username
            $html = getSimpleHTMLDOM(
                self::URI . '/search?q=' . urlencode($this->getInput('u'))
            );

            for ($j = 0; $j < 5; $j++) {
                if (strtolower($html->find('div.user', $j)->find('a', 0)->plaintext) === strtolower($this->getInput('u'))) {
                    $html = getSimpleHTMLDOM(
                        self::URI . $html->find('div.user', $j)->find('a', 0)->getAttribute('href')
                    );
                    break;
                }
            }
        }
        $this->userName = $html->find('div#profileTop', 0)->find('h1', 0)->plaintext;

        for ($i = 0; $i < 10; $i++) {
            $track = $html->find('div.post', $i);
            $item = [];
            $item['author'] = $track->find('h2', 0)->plaintext;
            $item['title'] = $track->find('h2', 0)->plaintext;
            $item['content'] = $track->find('a.thumb', 0) . '<br/>' . $track->find('h2', 0)->plaintext;
            $item['id'] = self::URI . $track->find('a.no-ajaxy', 0)->getAttribute('href');
            $item['uri'] = self::URI . $track->find('a.no-ajaxy', 0)->getAttribute('href');
            $this->items[] = $item;
        }
    }

    /**
     * Openwhyd redirects /u/ID to the page under the username.
     * Redirects are not followed by default, so follow it here, staying on openwhyd.org.
     */
    private function getProfile(string $url): \simple_html_dom
    {
        try {
            return getSimpleHTMLDOM($url);
        } catch (HttpException $e) {
            $location = urljoin($url, $e->response->getHeader('location') ?? '');
            if ($e->getCode() !== 307 || ! str_starts_with($location, self::URI . '/')) {
                throw $e;
            }
            return getSimpleHTMLDOM($location);
        }
    }

    public function getName(): string
    {
        return (! empty($this->userName) ? $this->userName . ' - ' : '') . 'Openwhyd';
    }
}
