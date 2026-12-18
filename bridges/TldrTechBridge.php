<?php

declare(strict_types=1);

class TldrTechBridge extends BridgeAbstract
{
    const MAINTAINER = 'sqrtminusone';

    const NAME = 'TLDR Tech Newsletter';

    const URI = 'https://tldr.tech/';

    const DESCRIPTION = 'Return newsletter articles from TLDR Tech';

    const PARAMETERS = [
        '' => [
            'limit' => [
                'name' => 'Maximum number of articles to return',
                'type' => 'number',
                'required' => true,
                'exampleValue' => 10,
                'defaultValue' => 10,
            ],
            'topic' => [
                'name' => 'Topic',
                'type' => 'list',
                'values' => [
                    'Tech' => 'tech',
                    'Dev' => 'dev',
                    'AI' => 'ai',
                    'Information Security' => 'infosec',
                    'Product Management' => 'product',
                    'DevOps' => 'devops',
                    'Crypto' => 'crypto',
                    'Design' => 'design',
                    'Marketing' => 'marketing',
                    'Founders' => 'founders',
                    'Fintech' => 'fintech',
                    'Data' => 'data',
                    'IT' => 'it',
                    'Hardware' => 'hardware',
                ],
                'defaultValue' => 'tech',
            ],
        ],
    ];

    public function collectData(): void
    {
        $topic = $this->getInput('topic');
        $limit = $this->getInput('limit');

        $url = self::URI . 'api/latest/' . $topic;
        try {
            $response = getContents($url, [], [], true);
        } catch (HttpException $e) {
            $response = $e->response;
            if (! $response instanceof \Response || $response->getCode() !== 307) {
                throw $e;
            }
        }
        $location = $response->getHeader('Location');
        if (! str_starts_with($location, self::URI)) {
            throw new \Exception(
                'tldr.tech has tried redirecting away from the site: ' . $location
            );
        }
        $locationUrl = Url::fromString($location);

        $this->extractItem($locationUrl);
        if (count($this->items) >= $limit) {
            return;
        }

        $archives_url = self::URI . $topic . '/archives';
        $archives_html = getSimpleHTMLDOM($archives_url);
        $entries_root = $archives_html->find('div.content-center.mt-5', 0);
        foreach ($entries_root->children() as $child) {
            if ($child->tag != 'a') {
                continue;
            }
            $itemUrl = Url::fromString(self::URI . ltrim($child->href, '/'));
            if ($itemUrl == $locationUrl) {
                continue;
            }
            $this->extractItem($itemUrl);
            if (count($this->items) >= $limit) {
                break;
            }
        }
    }

    private function extractItem(Url $url): void
    {
        $pathParts = explode('/', $url->getPath());
        $date = strtotime(end($pathParts));
        try {
            [$content, $title] = $this->extractContent($url);

            $this->items[] = [
                'uri'       => (string) $url,
                'title'     => $title,
                'timestamp' => $date,
                'content'   => $content,
            ];
        } catch (HttpException) {
            // archive occasionally returns broken URLs
            return;
        }
    }

    /**
     * @return array<int, mixed>
     */
    private function extractContent(Url $url): array
    {
        $html = getSimpleHTMLDOMCached((string) $url);
        $content = $html->find('div.content-center.mt-5', 0);
        if (! $content) {
            throw new \Exception('Could not find content');
        }
        $subscribe_form = $content->find('div.mt-5 form', 0);
        if ($subscribe_form) {
            $subscribe_root = $subscribe_form;
            while ($subscribe_root->parent !== $content) {
                $subscribe_root = $subscribe_root->parent;
            }
            $content->removeChild($subscribe_root);
        }
        $privacy_link = $content->find("a[href='/privacy']", 0);
        if ($privacy_link) {
            $content->removeChild($privacy_link->parent->parent);
        }
        $headers = $content->find('h3.text-center.font-bold, h6.text-center.font-bold');
        foreach ($headers as $header) {
            if (trim($header->plaintext) === '') {
                continue;
            }
            $elem = $html->createElement('h3', $header->parent->plaintext);
            $elem->style = 'margin-top: 1.2em; margin-bottom: 0.5em;';
            $header_root = $header->parent;
            foreach ($header_root->children() as $child) {
                $header_root->removeChild($child);
            }
            $header_root->appendChild($elem);
        }

        foreach ($content->find('a.font-bold') as $a) {
            $a->removeAttribute('class');
            $elem = $html->createElement('b', $a->plaintext);
            $a->removeChild($a->firstChild());
            $a->appendChild($elem);
        }
        foreach ($content->find('article') as $article) {
            $article->style = 'margin-bottom: 12px;';
        }
        foreach ($content->children() as $child) {
            if ($child->tag != 'div') {
                continue;
            }
            foreach ($child->children() as $grandchild) {
                if ($grandchild->tag == 'div') {
                    $grandchild->style = 'margin-bottom: 12px;';
                }
            }
        }
        foreach ($content->find('section') as $section) {
            if (count($section->children()) === 0) {
                $content->removeChild($section);
            }
        }
        $title = $content->find('h2', 0);
        return [$content->innertext, $title->plaintext];
    }
}
