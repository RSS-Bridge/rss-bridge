<?php

class HeiseBridge extends FeedExpander
{
    const MAINTAINER = 'Dreckiger-Dan';

    const NAME = 'Heise Online';

    const URI = 'https://heise.de/';

    const CACHE_TIMEOUT = 1800; // 30min
    const DESCRIPTION = 'Returns the full articles instead of only the intro';

    const PARAMETERS = [[
        'category' => [
            'name' => 'Category',
            'type' => 'list',
            'values' => [
                // source: https://www.heise.de/news-extern/news.html
                'heise online News' => 'https://www.heise.de/rss/heise-atom.xml',
                'heise online IT' => 'https://www.heise.de/rss/heise-Rubrik-IT-atom.xml',
                'heise online Wissen' => 'https://www.heise.de/rss/heise-Rubrik-Wissen-atom.xml',
                'heise online Mobiles' => 'https://www.heise.de/rss/heise-Rubrik-Mobiles-atom.xml',
                'heise online Entertainment' => 'https://www.heise.de/rss/heise-Rubrik-Entertainment-atom.xml',
                'heise online Netzpolitik' => 'https://www.heise.de/rss/heise-Rubrik-Netzpolitik-atom.xml',
                'heise online Wirtschaft' => 'https://www.heise.de/rss/heise-Rubrik-Wirtschaft-atom.xml',
                'heise online Journal' => 'https://www.heise.de/rss/heise-Rubrik-Journal-atom.xml',
                // → https://www.heise.de/thema
                'heise online > Thema > Open Source' => 'https://www.heise.de/thema/Open-Source.xml',
                'heise online > Thema > Raumfahrt' => 'https://www.heise.de/thema/Raumfahrt.xml',
                'heise online Top-News' => 'https://www.heise.de/rss/heise-top-atom.xml',
                // 'iMonitor – Internet-Störungen'
                // => 'https://www.heise.de/netze/netzwerk-tools/imonitor-internet-stoerungen/feed/aktuelle-meldungen/',
                // 'heise tipps+tricks 🦄💻📱'
                // => 'https://www.heise.de/rss/tipps-und-tricks-atom.xml',
                'Alle Inhalte von heise+' => 'https://www.heise.de/rss/heiseplus-atom.xml',
                'heise Autos News' => 'https://www.heise.de/autos/feed.xml',
                'heise Developer - Neueste Meldungen' => 'https://www.heise.de/developer/feed.xml',
                'Der Dotnet-Doktor' => 'https://www.heise.de/thema/Der-Dotnet-Doktor.xml',
                'the next big thing' => 'https://www.heise.de/thema/the-next-big-thing.xml',
                'Continuous Architecture' => 'https://www.heise.de/thema/Continuous-Architecture.xml',
                'Der Pragmatische Architekt' => 'https://www.heise.de/thema/Der-Pragmatische-Architekt.xml',
                'Modernes C++' => 'https://www.heise.de/thema/Modernes-Cplusplus.xml',
                '"Ich roll\' dann mal aus"' => 'https://www.heise.de/thema/Ich-roll-dann-mal-aus.xml',
                'Neuigkeiten von der Insel' => 'https://www.heise.de/thema/Neuigkeiten-von-der-Insel.xml',
                'heise Foto' => 'https://www.heise.de/foto/feed.xml',
                // 'Top-Programme bei heise Download'
                // => 'https://www.heise.de/download/feed/top',
                'heise Security' => 'https://www.heise.de/security/feed.xml',
                'Security-Alert Meldungen' => 'https://www.heise.de/security/Alerts/feed.xml',
                "c't-Themen" => 'https://www.heise.de/ct/feed.xml',
                'Make - Neueste Meldungen' => 'https://www.heise.de/make/feed.xml',
                'iX News' => 'https://www.heise.de/ix/feed.xml',
                'Mac & i' => 'https://www.heise.de/mac-and-i/feed.xml',
                // 'Telepolis'
                // => 'https://www.heise.de/tp/news-atom.xml',
                // 'Aktuelle News von TechStage'
                // => 'https://www.techstage.de/rss.xml',
            ],
        ],
        'limit' => [
            'name' => 'Limit',
            'type' => 'number',
            'required' => false,
            'title' => 'Specify number of full articles to return',
            'defaultValue' => 5,
        ],
        'sessioncookie' => [
            'name' => 'Session Cookie',
            'required' => false,
            'title' => <<<'TITLE'
                If you have a heise+ subscription,
                you can enter your cookie (ssohls) here to
                have heise+ articles displayed in full.
                By default the cookie is 1 year valid.
                TITLE,
        ],
        'filter_angebote' => [
            'name' => 'Hide heise-Angebot articles',
            'type' => 'checkbox',
        ],
    ]];

    const LIMIT = 5;

    public function setInput(array $input): void
    {
        // Reject discontinued feeds before validation can fall back to the default category.
        $discontinuedFeeds = [
            'https://www.heise.de/developer/rss/tales-from-the-web-side-blog-atom.xml' => 'Tales from the Web side',
            'https://www.heise.de/developer/rss/colspan-dev-blog-atom.xml' => 'colspan',
            'https://www.heise.de/developer/rss/well-organized-blog-atom.xml' => 'Well Organized',
            'https://www.heise.de/developer/rss/von-menschen-und-maschinen-blog-atom.xml' => 'Von Menschen und Maschinen',
            'https://www.heise.de/ct/blog/blog-atom.xml' => "c't-Blog",
            'https://www.heise.de/ct/blog/blog-ctlabs-atom.xml' => "c't-Blog Labs",
            'https://www.heise.de/ct/blog/blog-fgit-atom.xml' => "c't-Blog Fair & Green IT",
            'https://www.heise.de/ct/blog/blog-rtfm-atom.xml' => "c't-Blog RTFM",
            'https://www.heise.de/tr/rss/news-atom.xml' => 'MIT Technology Review',
            'https://www.heise.de/tr/rss/blog-atom.xml' => 'MIT Technology Review Blog',
        ];
        $category = $input['category'] ?? '';
        if (is_string($category) && isset($discontinuedFeeds[$category])) {
            throwServerException(sprintf(
                'Heise no longer provides the "%s" feed. Please remove this subscription.',
                $discontinuedFeeds[$category]
            ));
        }

        // Translate legacy category URLs before validating the current category values.
        $legacyFeedUrls = [
            'https://www.heise.de/autos/rss/news-atom.xml' => 'https://www.heise.de/autos/feed.xml',
            'https://www.heise.de/developer/rss/news-atom.xml' => 'https://www.heise.de/developer/feed.xml',
            'https://www.heise.de/developer/rss/dotnet-doktor-blog-atom.xml' => 'https://www.heise.de/thema/Der-Dotnet-Doktor.xml',
            'https://www.heise.de/developer/rss/next-big-thing-blog-atom.xml' => 'https://www.heise.de/thema/the-next-big-thing.xml',
            'https://www.heise.de/developer/rss/continuous-architecture-blog-atom.xml' => 'https://www.heise.de/thema/Continuous-Architecture.xml',
            'https://www.heise.de/developer/rss/der-pragmatische-architekt-blog-atom.xml' => 'https://www.heise.de/thema/Der-Pragmatische-Architekt.xml',
            'https://www.heise.de/developer/rss/modernes-cplusplus-blog-atom.xml' => 'https://www.heise.de/thema/Modernes-Cplusplus.xml',
            'https://www.heise.de/developer/rss/ich-roll-dann-mal-aus-atom.xml' => 'https://www.heise.de/thema/Ich-roll-dann-mal-aus.xml',
            'https://www.heise.de/developer/rss/neuigkeiten-von-der-insel-blog-atom.xml' => 'https://www.heise.de/thema/Neuigkeiten-von-der-Insel.xml',
            'https://www.heise.de/foto/rss/news-atom.xml' => 'https://www.heise.de/foto/feed.xml',
            'https://www.heise.de/security/rss/news-atom.xml' => 'https://www.heise.de/security/feed.xml',
            'https://www.heise.de/security/rss/alert-news-atom.xml' => 'https://www.heise.de/security/Alerts/feed.xml',
            'https://www.heise.de/ct/rss/artikel-atom.xml' => 'https://www.heise.de/ct/feed.xml',
            'https://www.heise.de/make/rss/hardware-hacks-atom.xml' => 'https://www.heise.de/make/feed.xml',
            'https://www.heise.de/ix/rss/news-atom.xml' => 'https://www.heise.de/ix/feed.xml',
            'https://www.heise.de/mac-and-i/news-atom.xml' => 'https://www.heise.de/mac-and-i/feed.xml',
        ];
        if (is_string($category) && isset($legacyFeedUrls[$category])) {
            $input['category'] = $legacyFeedUrls[$category];
        }
        parent::setInput($input);
    }

    public function collectData(): void
    {
        $this->collectExpandableDatas(
            $this->getInput('category'),
            $this->getInput('limit') ?: static::LIMIT
        );
    }

    /**
     * @return mixed[]
     */
    protected function parseItem(array $item): array
    {
        $sessioncookie = $this->getInput('sessioncookie');

        // strip rss parameter
        $item['uri'] = explode('?', $item['uri'])[0];

        // ignore TechStage articles
        if (! str_starts_with($item['uri'], 'https://www.heise.de')) {
            return $item;
        }

        // These cause memory leaks in simple_html_dom
        $skipped = [
            'https://www.heise.de/bestenlisten/testsieger/die-besten-saugroboter-im-test-aufzug-fuer-die-wischmopps-greifarm-fuer-socken/2dxtvlp',
            'https://www.heise.de/bestenlisten/testsieger/top-10-der-beste-mini-pc-mit-windows-11-im-test-amd-ryzen-dominiert/6cybv8w',
            'https://www.heise.de/bestenlisten/testsieger/top-10-der-beste-maehroboter-ohne-begrenzungskabel-mit-kamera-gps-oder-lidar/gb7xhbg',
        ];
        if (in_array($item['uri'], $skipped, true)) {
            $this->logger->debug(sprintf('skip: %s', $item['uri']));
            return $item;
        }

        // abort on heise+ articles
        if ($sessioncookie == '' && str_starts_with($item['title'], 'heise+ |')) {
            $item['uri'] = 'https://archive.is/newest/' . $item['uri'];
            return $item;
        }

        // filter "heise-Angebot" articles
        if ($this->getInput('filter_angebote') && str_starts_with($item['title'], 'heise-Angebot:')) {
            return [];
        }

        $item['uri'] .= '?seite=all';
        $article = getSimpleHTMLDOM($item['uri'], [
            'cookie: ssohls=' . $sessioncookie,
        ]);

        $article = defaultLinkTo($article, $item['uri']);
        $item = $this->addArticleToItem($item, $article);

        $article->clear();

        // Manually trigger gc to reduce memory usage
        gc_collect_cycles();

        return $item;
    }

    /**
     * @param array<string, mixed> $item
     */
    private function addArticleToItem(array $item, simple_html_dom $article): array
    {
        // relink URIs, as the previous a-img tags weren't recognized by this function
        $article = defaultLinkTo($article, $item['uri']);

        // remove unwanted stuff
        foreach (
            $article->find('figure.branding, figure.a-inline-image, a-ad, div.ho-text, a-img, .opt-in__title,
            .a-toc__list, a-collapse, .opt-in__description, .opt-in__footnote, .opt-in__bg-image, .notice-banner__text, .notice-banner__link, .ad, .ad--inread') as $element
        ) {
            $element->remove();
        }
        foreach ($article->find('img') as $element) {
            if (str_contains($element->alt, 'l+f')) {
                $element->remove();
            }
        }
        // reload html, as remove() is buggy
        $article = str_get_html($article->outertext);

        $header = $article->find('header.a-article-header', 0);
        if ($header) {
            $headerElements = $header->find('p, figure img, noscript img');
            $item['content'] = implode('', $headerElements);

            $authors = $header->find('.creator__names .creator__name');
            if ($authors) {
                $item['author'] = implode(', ', array_map(fn (simple_html_dom_node $e): string => $e->plaintext, $authors));
            }
        }
        foreach ($article->find('div.video__yt-container') as &$ytvideo) {
            $ytResult = handleYoutube($ytvideo->innertext);
            if ($ytResult) {
                // check if video is in header or article for correct positioning
                if (strpos($header->innertext, (string) $ytvideo)) {
                    $item['content'] .= $ytResult;
                } else {
                    $ytvideo->innertext .= $ytResult;
                    $reloadneeded = 1;
                }
            }
        }

        // strip p tags inside of figcaption to avoid doubling it
        foreach ($article->find('figcaption p') as $elem) {
            $elem->outertext = $elem->plaintext;
            $reloadneeded = 1;
        }

        if (isset($reloadneeded)) {
            $article = str_get_html($article->outertext);
        }

        // fix mastodon embeds
        foreach ($article->find('embetty-mastodon') as &$post) {
            $url = $post->status;
            $parsedUrl = parse_url($url);
            $baseUrl = $parsedUrl['scheme'] . '://' . $parsedUrl['host'];
            if (isset($parsedUrl['port'])) {
                $baseUrl .= ':' . $parsedUrl['port'];
            }
            $post->innertext = <<<EOD
<blockquote class='mastodon-embed' data-embed-url='{$url}/embed'
    style='background: #FCF8FF; border-radius: 8px; border: 1px solid #C9C4DA;
    margin: 0; max-width: 540px; min-width: 270px; overflow: hidden; padding: 0;'>
<a href='{$url}' target='_blank'>Embedded Mastodon post: {$url}</a>
</blockquote>
<script data-allowed-prefixes='{$baseUrl}' async src='{$baseUrl}/embed.js'></script>
EOD;
        }

        $categories = $article->find('.article-footer__topics ul.topics li.topics__item a-topic a');
        foreach ($categories as $category) {
            $item['categories'][] = trim($category->plaintext);
        }

        $content = $article->find('.article-content', 0);
        if ($content) {
            $contentElements = $content->find(
                // phpcs:ignore
                'p, h3, ul, ol, table, pre, noscript img, noscript iframe, a-bilderstrecke h2, a-bilderstrecke figure, a-bilderstrecke figcaption, figure figcaption.a-caption div.text, div.update-box__datetime'
            );
            $item['content'] .= implode('', $contentElements);
        }

        return $item;
    }
}
