<?php

class FallGuysBridge extends BridgeAbstract
{
    const MAINTAINER = 'User123698745';

    const NAME = 'Fall Guys';

    const BASE_URI = 'https://www.fallguys.com';

    const URI = self::BASE_URI . '/news';

    const CACHE_TIMEOUT = 600; // 10min
    const DESCRIPTION = 'News from the Fall Guys website';

    const DEFAULT_LOCALE = 'en-US';

    const PARAMETERS = [
        [
            'locale' => [
                'name' => 'Language',
                'type' => 'list',
                'values' => [
                    'English' => 'en-US',
                    'لعربية' => 'ar',
                    'Deutsch' => 'de',
                    'Español (Spain)' => 'es-ES',
                    'Español (LA)' => 'es-MX',
                    'Français' => 'fr',
                    'Italiano' => 'it',
                    '日本語' => 'ja',
                    '한국어' => 'ko',
                    'Polski' => 'pl',
                    'Português (Brasil)' => 'pt-BR',
                    'Русский' => 'ru',
                    'Türkçe' => 'tr',
                    '简体中文' => 'zh-CN',
                ],
                'defaultValue' => self::DEFAULT_LOCALE,
            ],
        ],
    ];

    public function collectData(): void
    {
        $newsData = self::requestJsonData(self::getURI(), false);

        foreach ($newsData->props->pageProps->newsList as $newsItem) {
            $newsItemUrl = self::buildNewsUri($newsItem->slug);
            $newsItemTitle = $newsItem->header->title;

            $headerDescription = property_exists($newsItem->header, 'description') ? $newsItem->header->description : '';
            $headerImage = $newsItem->newsLandingConfig->options[0]->image;
            if (property_exists($headerImage, 'imageAsset')) {
                $headerImageUrl = $headerImage->imageAsset->url;
            } else {
                $headerImageUrl = $headerImage->src->url;
            }

            $contentImages = [$headerImageUrl];

            $content = <<<HTML
            <p>{$headerDescription}</p>
            <p><img src="{$headerImageUrl}"></p>
            HTML;

            try {
                $newsItemData = self::requestJsonData($newsItemUrl, true);
            } catch (\Exception $e) {
                $this->logger->error(sprintf('Failed to request data for news item "%s" (%s)', $newsItemTitle, $newsItemUrl), [
                    'e' => $e,
                ]);
                $newsItemData = null;
            }
            if (! $newsItemData) {
                $this->logger->error(sprintf('Failed to parse json data for news item "%s" (%s)', $newsItemTitle, $newsItemUrl));
            } else {
                foreach ($newsItemData->props->pageProps->pageData->content->items as $contentItem) {
                    if (property_exists($contentItem, 'articleCopy')) {
                        if (property_exists($contentItem->articleCopy, 'title')) {
                            $title = $contentItem->articleCopy->title;

                            $content .= <<<HTML
                            <h2>{$title}</h2>
                            HTML;
                        }

                        $text = $contentItem->articleCopy->copy;

                        $content .= <<<HTML
                        <p>{$text}</p>
                        HTML;
                    } elseif (property_exists($contentItem, 'articleImage')) {
                        $image = $contentItem->articleImage->imageSrc;

                        if ($image != $headerImageUrl) {
                            $contentImages[] = $image;

                            $content .= <<<HTML
                            <p><img src="{$image}"></p>
                            HTML;
                        }
                    } elseif (property_exists($contentItem, 'embeddedVideo')) {
                        $mediaOptions = $contentItem->embeddedVideo->mediaOptions;
                        $mainContentOptions = $contentItem->embeddedVideo->mainContentOptions;

                        if (count($mediaOptions) === count($mainContentOptions)) {
                            for ($i = 0; $i < count($mediaOptions); $i++) {
                                if (property_exists($mediaOptions[$i], 'youtubeVideo')) {
                                    $videoID = $mediaOptions[$i]->youtubeVideo->contentId;
                                    $videoHtml = handleYoutube($videoID);

                                    $content .= '<p>' . $videoHtml;

                                    $image = $mainContentOptions[$i]->image->src ?? '';
                                    if ($image != $headerImageUrl) {
                                        $contentImages[] = $image;

                                        $content .= '<img src="{$image}"><br>';
                                    }

                                    $content .= '</p>';
                                }
                            }
                        }
                    } else {
                        $this->logger->warning(sprintf('Unsupported content item in news item "%s" (%s)', $newsItemTitle, $newsItemUrl));
                    }
                }
            }

            $item = [
                'uid' => $newsItem->id,
                'uri' => $newsItemUrl,
                'title' => $newsItemTitle,
                'timestamp' => $newsItem->activeDate,
                'content' => $content,
                'enclosures' => $contentImages,
            ];

            $this->items[] = $item;
        }
    }

    public function getURI(): string
    {
        return self::buildNewsUri('');
    }

    public function getIcon(): string
    {
        return self::BASE_URI . '/favicon.ico';
    }

    private function buildNewsUri(string $slug): string
    {
        $locale = $this->getInput('locale') ?? self::DEFAULT_LOCALE;
        $uri = self::BASE_URI . '/news';
        if ($slug) {
            $uri = $uri . '/' . $slug;
        }
        return $uri . '?lang=' . $locale;
    }

    private function requestJsonData(string $url, bool $useCache): mixed
    {
        $html = $useCache ? getSimpleHTMLDOMCached($url) : getSimpleHTMLDOM($url);
        $jsonElement = $html->find('#__NEXT_DATA__', 0);
        $json = $jsonElement ? $jsonElement->innertext : null;
        return json_decode($json);
    }
}
