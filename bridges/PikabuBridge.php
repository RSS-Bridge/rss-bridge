<?php

class PikabuBridge extends BridgeAbstract
{
    const NAME = 'Пикабу';

    const URI = 'https://pikabu.ru';

    const DESCRIPTION = 'Посты Пикабу по тегу, сообществу, пользователю или теме';

    const MAINTAINER = 'em92';

    const TEST_DETECT_PARAMETERS = [
        'https://pikabu.ru/tag/IT' => [
            'context' => 'По тегу',
            'tag' => 'IT',
            'filter' => 'new',
        ],
        'https://pikabu.ru/tag/IT/hot' => [
            'context' => 'По тегу',
            'tag' => 'IT',
            'filter' => 'new',
        ],
        'https://pikabu.ru/tag/IT/best' => [
            'context' => 'По тегу',
            'tag' => 'IT',
            'filter' => 'best',
        ],
        'https://pikabu.ru/tag/IT?st=2&r=1' => [
            'context' => 'По тегу',
            'tag' => 'IT',
            'filter' => 'best',
        ],
        'https://m.pikabu.ru/tag/%D0%9A%D0%BE%D1%82/' => [
            'context' => 'По тегу',
            'tag' => 'Кот',
            'filter' => 'new',
        ],
        'https://pikabu.ru/community/debriefing' => [
            'context' => 'По сообществу',
            'community' => 'debriefing',
            'filter' => 'new',
        ],
        'https://pikabu.ru/community/debriefing/hot' => [
            'context' => 'По сообществу',
            'community' => 'debriefing',
            'filter' => 'hot',
        ],
        'https://pikabu.ru/community/debriefing/best' => [
            'context' => 'По сообществу',
            'community' => 'debriefing',
            'filter' => 'best',
        ],
        'https://pikabu.ru/@balisangre' => [
            'context' => 'По пользователю',
            'user' => 'balisangre',
            'user_filter' => 'time',
        ],
        'https://pikabu.ru/@balisangre/rating' => [
            'context' => 'По пользователю',
            'user' => 'balisangre',
            'user_filter' => 'rating',
        ],
        'https://pikabu.ru/@balisangre/mine' => [
            'context' => 'По пользователю',
            'user' => 'balisangre',
            'user_filter' => 'mine',
        ],
        'https://pikabu.ru/themes/animals' => [
            'context' => 'По теме',
            'theme' => 'animals',
            'theme_filter' => 'hot',
        ],
        'https://pikabu.ru/themes/animals?feed=new' => [
            'context' => 'По теме',
            'theme' => 'animals',
            'theme_filter' => 'new',
        ],
        'https://pikabu.ru/themes/animals?feed=best' => [
            'context' => 'По теме',
            'theme' => 'animals',
            'theme_filter' => 'best',
        ],
        'https://pikabu.ru/community/debriefing/search' => null,
        'https://pikabu.ru/story/post_123' => null,
        'https://example.com/tag/IT' => null,
    ];

    const ELEMENTS_TO_REMOVE = [
        '.story__read-more',
        'script',
        'svg.story-image__stretch',
        'a[hidden]',
    ];

    // contexts sharing a parameter name need compatible values, so user and theme have their own;
    // old tag feeds with filter=hot are treated as "new"
    const PARAMETERS = [
        'По тегу' => [
            'tag' => [
                'name' => 'Тег',
                'exampleValue' => 'it',
                'required' => true,
            ],
            'filter' => [
                'name' => 'Сортировка',
                'type' => 'list',
                'values' => [
                    'Свежее' => 'new',
                    'Лучшее' => 'best',
                ],
                'defaultValue' => 'new',
            ],
        ],
        'По сообществу' => [
            'community' => [
                'name' => 'Сообщество',
                'exampleValue' => 'linux',
                'required' => true,
            ],
            'filter' => [
                'name' => 'Сортировка',
                'type' => 'list',
                'values' => [
                    'Все посты' => 'new',
                    'Горячее' => 'hot',
                    'Лучшее' => 'best',
                ],
                'defaultValue' => 'new',
            ],
        ],
        'По пользователю' => [
            'user' => [
                'name' => 'Пользователь',
                'exampleValue' => 'balisangre',
                'required' => true,
            ],
            'user_filter' => [
                'name' => 'Сортировка',
                'type' => 'list',
                'values' => [
                    'По времени' => 'time',
                    'По рейтингу' => 'rating',
                    '[Моё]' => 'mine',
                ],
                'defaultValue' => 'time',
            ],
        ],
        'По теме' => [
            'theme' => [
                'name' => 'Тема',
                'exampleValue' => 'animals',
                'required' => true,
            ],
            'theme_filter' => [
                'name' => 'Сортировка',
                'type' => 'list',
                'values' => [
                    'Горячее' => 'hot',
                    'Свежее' => 'new',
                    'Лучшее' => 'best',
                ],
                'defaultValue' => 'hot',
            ],
        ],
    ];

    public function getURI(): string
    {
        if ($this->getInput('tag')) {
            $uri = self::URI . '/tag/' . rawurlencode($this->getInput('tag'));
            if ($this->getInput('filter') == 'best') {
                $uri .= '/best';
            }
            return $uri;
        }
        if ($this->getInput('community')) {
            $uri = self::URI . '/community/' . rawurlencode($this->getInput('community'));
            if ($this->getInput('filter') != 'new') {
                $uri .= '/' . rawurlencode($this->getInput('filter'));
            }
            return $uri;
        }
        if ($this->getInput('user')) {
            $uri = self::URI . '/@' . rawurlencode($this->getInput('user'));
            if ($this->getInput('user_filter') != 'time') {
                $uri .= '/' . rawurlencode($this->getInput('user_filter'));
            }
            return $uri;
        }
        // theme pages select the order with a query parameter instead of a path
        if ($this->getInput('theme')) {
            $uri = self::URI . '/themes/' . rawurlencode($this->getInput('theme'));
            if ($this->getInput('theme_filter') != 'hot') {
                $uri .= '?feed=' . rawurlencode($this->getInput('theme_filter'));
            }
            return $uri;
        }
        return parent::getURI();
    }

    public function getIcon(): string
    {
        return 'https://cs.pikabu.ru/assets/images/apple-touch-icon-152x152.png';
    }

    public function getName(): string
    {
        if ($this->getInput('tag')) {
            // old tag feeds with filter=hot have no label in the tag list
            $name = 'Тег ' . $this->getInput('tag') . ' (' . ($this->getKey('filter') ?? 'Свежее') . ')';
        } elseif ($this->getInput('community')) {
            $name = 'Сообщество ' . $this->getInput('community') . ' (' . $this->getKey('filter') . ')';
        } elseif ($this->getInput('user')) {
            $name = 'Пользователь ' . $this->getInput('user') . ' (' . $this->getKey('user_filter') . ')';
        } elseif ($this->getInput('theme')) {
            $name = 'Тема ' . $this->getInput('theme') . ' (' . $this->getKey('theme_filter') . ')';
        } else {
            return parent::getName();
        }
        return parent::getName() . ' - ' . $name;
    }

    public function detectParameters(string $url): ?array
    {
        if (! in_array(parse_url($url, PHP_URL_HOST), ['pikabu.ru', 'www.pikabu.ru', 'm.pikabu.ru'], true)) {
            return null;
        }
        $path = rtrim(rawurldecode(parse_url($url, PHP_URL_PATH) ?? ''), '/');
        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);

        if (preg_match('#^/tag/([^/]+)$#', $path, $matches)) {
            if (($query['st'] ?? '') == '2') {
                return [
                    'context' => 'По тегу',
                    'tag' => $matches[1],
                    'filter' => 'best',
                ];
            }
            return [
                'context' => 'По тегу',
                'tag' => $matches[1],
                'filter' => 'new',
            ];
        }
        if (preg_match('#^/tag/([^/]+)/hot$#', $path, $matches)) {
            // tag pages have no separate "hot" order
            return [
                'context' => 'По тегу',
                'tag' => $matches[1],
                'filter' => 'new',
            ];
        }
        if (preg_match('#^/tag/([^/]+)/best$#', $path, $matches)) {
            return [
                'context' => 'По тегу',
                'tag' => $matches[1],
                'filter' => 'best',
            ];
        }

        if (preg_match('#^/community/([^/]+)$#', $path, $matches)) {
            return [
                'context' => 'По сообществу',
                'community' => $matches[1],
                'filter' => 'new',
            ];
        }
        if (preg_match('#^/community/([^/]+)/hot$#', $path, $matches)) {
            return [
                'context' => 'По сообществу',
                'community' => $matches[1],
                'filter' => 'hot',
            ];
        }
        if (preg_match('#^/community/([^/]+)/best$#', $path, $matches)) {
            return [
                'context' => 'По сообществу',
                'community' => $matches[1],
                'filter' => 'best',
            ];
        }

        if (preg_match('#^/@([^/]+)$#', $path, $matches)) {
            return [
                'context' => 'По пользователю',
                'user' => $matches[1],
                'user_filter' => 'time',
            ];
        }
        if (preg_match('#^/@([^/]+)/rating$#', $path, $matches)) {
            return [
                'context' => 'По пользователю',
                'user' => $matches[1],
                'user_filter' => 'rating',
            ];
        }
        if (preg_match('#^/@([^/]+)/mine$#', $path, $matches)) {
            return [
                'context' => 'По пользователю',
                'user' => $matches[1],
                'user_filter' => 'mine',
            ];
        }

        if (preg_match('#^/themes/([^/]+)$#', $path, $matches)) {
            if (($query['feed'] ?? '') == 'new') {
                return [
                    'context' => 'По теме',
                    'theme' => $matches[1],
                    'theme_filter' => 'new',
                ];
            }
            if (($query['feed'] ?? '') == 'best') {
                return [
                    'context' => 'По теме',
                    'theme' => $matches[1],
                    'theme_filter' => 'best',
                ];
            }
            return [
                'context' => 'По теме',
                'theme' => $matches[1],
                'theme_filter' => 'hot',
            ];
        }

        return null;
    }

    public function collectData(): void
    {
        $text_html = $this->getContentsFollowingRedirects($this->getURI());
        // pages may contain stray UTF-8 bytes (e.g. in the footer of theme pages),
        // iconv() fails on them, while mb_convert_encoding() replaces them
        $text_html = mb_convert_encoding($text_html, 'UTF-8', 'Windows-1251');
        $html = str_get_html($text_html);

        foreach ($html->find('article.story') as $post) {
            // ad placeholders have no time, skip anything else without a title or content too
            $time = $post->find('time.story__datetime', 0);
            $title_element = $post->find('.story__title-link', 0);
            $content = $post->find('.story__content-inner', 0);
            if ($time === null || $title_element === null || $content === null) {
                continue;
            }
            if (str_contains($title_element->href, 'from=cpm')) {
                // skip sponsored posts
                continue;
            }

            foreach (self::ELEMENTS_TO_REMOVE as $selector) {
                foreach ($post->find($selector) as $el) {
                    $el->outertext = '';
                }
            }

            foreach ($post->find('[data-type=gifx]') as $el) {
                $src = $el->getAttribute('data-source');
                $el->outertext = '<img src="' . $src . '">';
            }

            // video players are rendered by JS, replace them with a thumbnail linked to the video
            foreach ($post->find('[data-type=video]') as $el) {
                $src = $el->getAttribute('data-source');
                if (preg_match('#youtube\.com/embed/([\w-]+)#', $src, $matches)) {
                    $src = 'https://www.youtube.com/watch?v=' . $matches[1];
                }
                $el->outertext = $this->videoLink($src, $el->getAttribute('data-thumbnail-url'));
            }
            foreach ($post->find('[data-type=video-file]') as $el) {
                $source = $el->find('source', 0);
                $src = $source ? $source->getAttribute('src') : $el->getAttribute('data-video-url');
                $el->outertext = $this->videoLink($src, $el->getAttribute('data-poster'));
            }

            // external links go through a redirect: https://pikabu.ru/story/...?u=<url>&t=...&h=...
            foreach ($post->find('a') as $a) {
                if (! str_starts_with($a->href, self::URI . '/')) {
                    continue;
                }
                parse_str(parse_url($a->href, PHP_URL_QUERY) ?? '', $query);
                if (isset($query['u']) && preg_match('#^https?://#', $query['u'])) {
                    $a->href = htmlspecialchars($query['u']);
                }
            }

            foreach ($post->find('img') as $img) {
                // full size image, then lazy loaded one
                $src = $img->getAttribute('data-large-image') ?: $img->getAttribute('data-src') ?: $img->getAttribute('src');
                if (! $src) {
                    continue;
                }
                $img->outertext = '<img src="' . $src . '">';

                // images are wrapped in links to the post itself, we don't need them
                $parent = $img->parent();
                if ($parent->tag == 'a' && $parent->href == $title_element->href) {
                    $parent->outertext = $img->outertext;
                }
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
            $categories = array_values(array_unique(array_map(html_entity_decode(...), $categories)));

            $item = [];
            $item['categories'] = $categories;
            // some posts have two .user__nick links, the first one is only an avatar
            $item['author'] = html_entity_decode($post->getAttribute('data-author-name'));
            $item['title'] = html_entity_decode($title_element->plaintext);
            $item['content'] = strip_tags(
                backgroundToImg($content->innertext),
                '<br><p><img><a><s><b><i><blockquote><ul><ol><li><h2><h3><figure>'
            );
            // the page is indented with tabs, which are left over after stripping the layout tags
            $item['content'] = trim(preg_replace('/\s+/', ' ', $item['content']));
            if ($item['content'] !== '') {
                // drop class, target and other attributes; links to users are relative, e.g. /@name
                $item['content'] = (string) defaultLinkTo(sanitize($item['content']), self::URI);
            }
            $item['uri'] = $title_element->href;
            $item['timestamp'] = strtotime($time->getAttribute('datetime'));
            $this->items[] = $item;
        }
    }

    private function videoLink(string|false $src, string|false $thumbnail): string
    {
        if ($thumbnail) {
            return '<p><a href="' . $src . '"><img src="' . $thumbnail . '"></a></p>';
        }
        return '<p><a href="' . $src . '">Видео</a></p>';
    }

    // tag pages redirect to the tag's canonical case (e.g. /tag/it -> /tag/IT),
    // so follow redirects that stay on pikabu.ru
    private function getContentsFollowingRedirects(string $url, int|float $max_redirects = 1): string
    {
        try {
            return getContents($url);
        } catch (HttpException $e) {
            $location = $e->response->getHeader('location');
            if (! in_array($e->getCode(), [301, 302, 303], true) || ! $location || $max_redirects <= 0) {
                throw $e;
            }
            $location = urljoin($url, $location);
            if (! str_starts_with($location, self::URI . '/')) {
                throw $e;
            }
            return $this->getContentsFollowingRedirects($location, $max_redirects - 1);
        }
    }
}
