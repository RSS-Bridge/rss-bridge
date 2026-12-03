<?php

class PikabuBridge extends BridgeAbstract
{
    const NAME = 'Пикабу';
    const URI = 'https://pikabu.ru';
    const DESCRIPTION = 'Посты Пикабу по тегу, сообществу, пользователю или теме';
    const MAINTAINER = 'em92';

    // tag pages have no separate "hot" order, /tag/<tag>/hot returns the same posts as "new",
    // so old feeds with filter=hot fall back to the default
    const PARAMETERS = [
        'По тегу' => [
            'tag' => [
                'name' => 'Тег',
                'exampleValue' => 'it',
                'required' => true
            ],
            'filter' => [
                'name' => 'Фильтр',
                'type' => 'list',
                'values' => [
                    'Свежее' => 'new',
                    'Лучшее' => 'best',
                ],
                'defaultValue' => 'new',
            ]
        ],
        'По сообществу' => [
            'community' => [
                'name' => 'Сообщество',
                'exampleValue' => 'linux',
                'required' => true
            ],
            'filter' => [
                'name' => 'Фильтр',
                'type' => 'list',
                'values' => [
                    'Все посты' => 'new',
                    'Горячее' => 'hot',
                    'Лучшее' => 'best',
                ],
                'defaultValue' => 'new',
            ]
        ],
        'По пользователю' => [
            'user' => [
                'name' => 'Пользователь',
                'exampleValue' => 'admin',
                'required' => true
            ],
            'filter' => [
                'name' => 'Фильтр',
                'type' => 'list',
                'values' => [
                    'По времени' => 'time',
                    'По рейтингу' => 'rating',
                    '[Моё]' => 'mine',
                ],
                'defaultValue' => 'time',
            ]
        ],
        'По теме' => [
            'theme' => [
                'name' => 'Тема',
                'exampleValue' => 'animals',
                'required' => true
            ],
            'filter' => [
                'name' => 'Фильтр',
                'type' => 'list',
                'values' => [
                    'Горячее' => 'hot',
                    'Свежее' => 'new',
                    'Лучшее' => 'best',
                ],
                'defaultValue' => 'hot',
            ]
        ]
    ];

    protected $title = null;

    public function getURI()
    {
        // theme pages select the order with a query parameter instead of a path
        if ($this->getInput('theme')) {
            $uri = self::URI . '/themes/' . rawurlencode($this->getInput('theme'));
            if ($this->getInput('filter') != 'hot') {
                $uri .= '?feed=' . rawurlencode($this->getInput('filter'));
            }
            return $uri;
        }

        if ($this->getInput('tag')) {
            $uri = self::URI . '/tag/' . rawurlencode($this->getInput('tag'));
            $default_filter = 'new';
        } elseif ($this->getInput('community')) {
            $uri = self::URI . '/community/' . rawurlencode($this->getInput('community'));
            $default_filter = 'new';
        } elseif ($this->getInput('user')) {
            $uri = self::URI . '/@' . rawurlencode($this->getInput('user'));
            $default_filter = 'time';
        } else {
            return parent::getURI();
        }

        // the site's default order is the bare page, other orders have their own path
        if ($this->getInput('filter') != $default_filter) {
            $uri .= '/' . rawurlencode($this->getInput('filter'));
        }
        return $uri;
    }

    public function getIcon()
    {
        return 'https://cs.pikabu.ru/assets/favicon.ico';
    }

    public function getName()
    {
        if (is_null($this->title)) {
            return parent::getName();
        } else {
            return $this->title . ' - ' . parent::getName();
        }
    }

    public function detectParameters($url)
    {
        if (!in_array(parse_url($url, PHP_URL_HOST), ['pikabu.ru', 'www.pikabu.ru', 'm.pikabu.ru'])) {
            return null;
        }
        $path = rtrim(rawurldecode(parse_url($url, PHP_URL_PATH) ?? ''), '/');
        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);

        if (preg_match('#^/tag/([^/]+)$#', $path, $matches)) {
            if (($query['st'] ?? '') == '2') {
                return ['context' => 'По тегу', 'tag' => $matches[1], 'filter' => 'best'];
            }
            return ['context' => 'По тегу', 'tag' => $matches[1], 'filter' => 'new'];
        }
        if (preg_match('#^/tag/([^/]+)/hot$#', $path, $matches)) {
            // tag pages have no separate "hot" order
            return ['context' => 'По тегу', 'tag' => $matches[1], 'filter' => 'new'];
        }
        if (preg_match('#^/tag/([^/]+)/best$#', $path, $matches)) {
            return ['context' => 'По тегу', 'tag' => $matches[1], 'filter' => 'best'];
        }

        if (preg_match('#^/community/([^/]+)$#', $path, $matches)) {
            return ['context' => 'По сообществу', 'community' => $matches[1], 'filter' => 'new'];
        }
        if (preg_match('#^/community/([^/]+)/hot$#', $path, $matches)) {
            return ['context' => 'По сообществу', 'community' => $matches[1], 'filter' => 'hot'];
        }
        if (preg_match('#^/community/([^/]+)/best$#', $path, $matches)) {
            return ['context' => 'По сообществу', 'community' => $matches[1], 'filter' => 'best'];
        }

        if (preg_match('#^/@([^/]+)$#', $path, $matches)) {
            return ['context' => 'По пользователю', 'user' => $matches[1], 'filter' => 'time'];
        }
        if (preg_match('#^/@([^/]+)/rating$#', $path, $matches)) {
            return ['context' => 'По пользователю', 'user' => $matches[1], 'filter' => 'rating'];
        }
        if (preg_match('#^/@([^/]+)/mine$#', $path, $matches)) {
            return ['context' => 'По пользователю', 'user' => $matches[1], 'filter' => 'mine'];
        }

        if (preg_match('#^/themes/([^/]+)$#', $path, $matches)) {
            if (($query['feed'] ?? '') == 'new') {
                return ['context' => 'По теме', 'theme' => $matches[1], 'filter' => 'new'];
            }
            if (($query['feed'] ?? '') == 'best') {
                return ['context' => 'По теме', 'theme' => $matches[1], 'filter' => 'best'];
            }
            return ['context' => 'По теме', 'theme' => $matches[1], 'filter' => 'hot'];
        }

        return null;
    }

    public function collectData()
    {
        $text_html = $this->getContentsFollowingRedirects($this->getURI());
        // pages may contain stray UTF-8 bytes (e.g. in the footer of theme pages),
        // iconv() fails on them, while mb_convert_encoding() replaces them
        $text_html = mb_convert_encoding($text_html, 'UTF-8', 'Windows-1251');
        $html = str_get_html($text_html);

        $this->title = $html->find('title', 0)->innertext;

        foreach ($html->find('article.story') as $post) {
            $time = $post->find('time.story__datetime', 0);
            if (is_null($time)) {
                continue;
            }

            $el_to_remove_selectors = [
                '.story__read-more',
                'script',
                'svg.story-image__stretch',
            ];

            foreach ($el_to_remove_selectors as $el_to_remove_selector) {
                foreach ($post->find($el_to_remove_selector) as $el) {
                    $el->outertext = '';
                }
            }

            foreach ($post->find('[data-type=gifx]') as $el) {
                $src = $el->getAttribute('data-source');
                $el->outertext = '<img src="' . $src . '">';
            }

            foreach ($post->find('img') as $img) {
                $src = $img->getAttribute('src');
                if (!$src) {
                    $src = $img->getAttribute('data-src');
                    if (!$src) {
                        continue;
                    }
                }
                $img->outertext = '<img src="' . $src . '">';

                // it is assumed, that img's parents are links to post itself
                // we don't need them
                $img->parent()->outertext = $img->outertext;
            }

            $categories = [];
            foreach ($post->find('.tags__tag') as $tag) {
                if ($tag->getAttribute('data-tag')) {
                    $categories[] = $tag->innertext;
                }
            }

            // community and theme are optional, not every post has them
            $community_name = $post->find('.story__community-name', 0);
            if ($community_name) {
                $categories[] = trim($community_name->plaintext);
            }
            $theme = $post->find('a.story__topic', 0);
            if ($theme) {
                $categories[] = trim($theme->plaintext);
            }
            $categories = array_values(array_unique($categories));

            $title_element = $post->find('.story__title-link', 0);
            if (str_contains($title_element->href, 'from=cpm')) {
                // skip sponsored posts
                continue;
            }

            $title = $title_element->plaintext;
            $community_link = $post->find('.story__community-link', 0);
            // adding special marker for "Maybe News" section
            // these posts are fake
            if (!is_null($community_link) && $community_link->getAttribute('href') == '/community/maybenews') {
                $title = '[' . trim($community_link->plaintext) . '] ' . $title;
            }

            $item = [];
            $item['categories'] = $categories;
            $item['author'] = trim($post->find('.user__nick', 0)->plaintext);
            $item['title'] = $title;
            $item['content'] = strip_tags(
                backgroundToImg($post->find('.story__content-inner', 0)->innertext),
                '<br><p><img><a><s>
			'
            );
            $item['uri'] = $title_element->href;
            $item['timestamp'] = strtotime($time->getAttribute('datetime'));
            $this->items[] = $item;
        }
    }

    // tag pages redirect to the tag's canonical case (e.g. /tag/it -> /tag/IT),
    // so follow redirects that stay on pikabu.ru
    private function getContentsFollowingRedirects($url, $max_redirects = 1)
    {
        try {
            return getContents($url);
        } catch (HttpException $e) {
            $location = $e->response->getHeader('location');
            if (!in_array($e->getCode(), [301, 302, 303], true) || !$location || $max_redirects <= 0) {
                throw $e;
            }
            $location = urljoin($url, $location);
            if (!str_starts_with($location, self::URI . '/')) {
                throw $e;
            }
            return $this->getContentsFollowingRedirects($location, $max_redirects - 1);
        }
    }
}
