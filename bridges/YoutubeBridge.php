<?php

class YoutubeBridge extends BridgeAbstract
{
    const NAME = 'YouTube';

    const URI = 'https://www.youtube.com';

    const CACHE_TIMEOUT = 60 * 60 * 3; // 3 hours
    const DESCRIPTION = 'Returns the 10 newest videos by username/channel/playlist or search';

    const PARAMETERS = [
        'By username' => [
            'u' => [
                'name' => 'username',
                'exampleValue' => 'LinusTechTips',
                'required' => true,
            ],
        ],
        'By channel id' => [
            'c' => [
                'name' => 'channel id',
                'exampleValue' => 'UCw38-8_Ibv_L6hlKChHO9dQ',
                'required' => true,
            ],
        ],
        'By custom name' => [
            'custom' => [
                'name' => 'custom name',
                'exampleValue' => 'LinusTechTips',
                'required' => true,
            ],
        ],
        'By playlist Id' => [
            'p' => [
                'name' => 'playlist id',
                'exampleValue' => 'PL8mG-RkN2uTzJc8N0EoyhdC54prvBBLpj',
                'required' => true,
            ],
        ],
        'Search result' => [
            's' => [
                'name' => 'search keyword',
                'exampleValue' => 'LinusTechTips',
                'required' => true,
            ],
            'pa' => [
                'name' => 'page',
                'type' => 'number',
                'title' => 'This option is not work anymore, as YouTube will always return the same page',
                'exampleValue' => 1,
            ],
        ],
        'global' => [
            'duration_min' => [
                'name' => 'min. duration (minutes)',
                'type' => 'number',
                'title' => 'Minimum duration for the video in minutes',
                'exampleValue' => 5,
            ],
            'duration_max' => [
                'name' => 'max. duration (minutes)',
                'type' => 'number',
                'title' => 'Maximum duration for the video in minutes',
                'exampleValue' => 10,
            ],
            'skip_members_only' => [
                'name' => 'Skip members-only videos',
                'type' => 'checkbox',
                'title' => 'Hide videos that require a channel membership to watch',
            ],
        ],
    ];

    private string $feedName = '';

    private string $feeduri = '';

    private string $feedIconUrl = '';

    // This took from repo BetterVideoRss of VerifiedJoseph.
    const URI_REGEX = '/(https?:\/\/(?:www\.)?(?:[a-zA-Z0-9-.]{2,256}\.[a-z]{2,20})(\:[0-9]{2    ,4})?(?:\/[a-zA-Z0-9@:%_\+.,~#"\'!?&\/\/=\-*]+|\/)?)/ims'; // phpcs:ignore

    public function collectData(): void
    {
        $cacheKey = 'youtube_rate_limit';
        if ($this->cache->get($cacheKey)) {
            throwRateLimitException();
        }
        try {
            $this->collectDataInternal();
        } catch (HttpException $e) {
            if ($e->getCode() === 429) {
                $this->cache->set($cacheKey, true, 60 * 16);
                throwRateLimitException();
            }
            throw $e;
        }
    }

    private function collectDataInternal(): void
    {
        $html = '';
        $url_feed = '';
        $url_listing = '';

        $username = $this->getInput('u');
        $channel = $this->getInput('c');
        $custom = $this->getInput('custom');
        $playlist = $this->getInput('p');
        $search = $this->getInput('s');

        $durationMin = $this->getInput('duration_min');
        $durationMax = $this->getInput('duration_max');

        // Whether to discriminate videos by duration
        $filterByDuration = $durationMin || $durationMax;

        if ($username) {
            // user and channel
            $url_feed = self::URI . '/feeds/videos.xml?user=' . urlencode($username);
            $url_listing = self::URI . '/user/' . urlencode($username) . '/videos';
        } elseif ($channel) {
            $url_feed = self::URI . '/feeds/videos.xml?channel_id=' . urlencode($channel);
            $url_listing = self::URI . '/channel/' . urlencode($channel) . '/videos';
        } elseif ($custom) {
            $url_listing = self::URI . '/' . urlencode($custom) . '/videos';
        }

        if ($url_feed || $url_listing) {
            // user, channel or custom
            $this->feeduri = $url_listing;
            if ($custom) {
                // Check if RSS feed data is already available in cache
                $customFeedCacheKey = 'youtube_custom_feed_' . strtolower($custom);
                $customFeedRssData = $this->cache->get($customFeedCacheKey);
                if (is_array($customFeedRssData) && ! $filterByDuration) {
                    // Only use the cached feed if not filtering by duration
                    $url_feed = $customFeedRssData['url_feed'];
                    $this->feedIconUrl = $customFeedRssData['feed_icon_url'];
                } else {
                    // Extract the feed url for the custom name
                    $html = $this->fetch($url_listing);
                    $jsonData = $this->extractJsonFromHtml($html);
                    // Pluck out the rss feed url
                    $url_feed = $jsonData->metadata->channelMetadataRenderer->rssUrl;
                    $this->feedIconUrl = $jsonData->metadata->channelMetadataRenderer->avatar->thumbnails[0]->url;
                    // Only cache the data if it was successfully extracted
                    // Otherwise a single unexpected response could block future attempts to fetch the feed
                    if ($url_feed && $this->feedIconUrl) {
                        $customFeedRssData = [
                            'url_feed' => $url_feed,
                            'feed_icon_url' => $this->feedIconUrl,
                        ];
                        $this->cache->set($customFeedCacheKey, $customFeedRssData, 30 * 24 * 60 * 60);
                    }
                }
            }
            if ($filterByDuration) {
                if (! $custom) {
                    // Fetch the html page
                    $html = $this->fetch($url_listing);
                    $jsonData = $this->extractJsonFromHtml($html);
                }
                $channel_id = '';
                if (isset($jsonData->contents)) {
                    $channel_id = $jsonData->metadata->channelMetadataRenderer->externalId;
                    $tabs = $jsonData->contents->twoColumnBrowseResultsRenderer->tabs ?? [];
                    // tabs[1] is Videos only if the channel has a Home tab, so prefer the selected tab
                    $jsonData = $tabs[1] ?? null;
                    foreach ($tabs as $tab) {
                        if (! empty($tab->tabRenderer->selected)) {
                            $jsonData = $tab;
                            break;
                        }
                    }
                    $jsonData = $jsonData->tabRenderer->content->richGridRenderer->contents;
                    // $jsonData = $jsonData->itemSectionRenderer->contents[0]->gridRenderer->items;
                    $this->fetchItemsFromFromJsonData($jsonData);
                } else {
                    throwServerException('Unable to get data from YouTube');
                }
            } else {
                // Fetch the xml feed
                $html = $this->fetchFeed($url_feed);
                if (! $html instanceof \simple_html_dom) {
                    return;
                }
                $this->extractItemsFromXmlFeed($html);
            }
            $this->feedName = str_replace(' - YouTube', '', $html->find('title', 0)->plaintext);
        } elseif ($playlist) {
            // playlist
            $url_feed = self::URI . '/feeds/videos.xml?playlist_id=' . urlencode($playlist);
            $url_listing = self::URI . '/playlist?list=' . urlencode($playlist);
            $html = $this->fetch($url_listing);
            $jsonData = $this->extractJsonFromHtml($html);
            // TODO: this method returns only first 100 video items
            // if it has more videos, playlistVideoListRenderer will have continuationItemRenderer as last element
            $jsonData = $jsonData->contents->twoColumnBrowseResultsRenderer->tabs[0] ?? null;
            if (! $jsonData) {
                // playlist probably doesnt exists
                throw new \Exception('Unable to find playlist: ' . $url_listing);
            }

            // Keeping the old JSON paths just in case YouTube is using them for some pages
            if (isset($jsonData->tabRenderer->content->sectionListRenderer->contents[0]->itemSectionRenderer->contents[0]->playlistVideoListRenderer)) {
                $jsonData = $jsonData->tabRenderer->content->sectionListRenderer->contents[0]->itemSectionRenderer;
                $jsonData = $jsonData->contents[0]->playlistVideoListRenderer->contents;
            } elseif (isset($jsonData->tabRenderer->content->sectionListRenderer->contents[0]->itemSectionRenderer->contents)) {
                $jsonData = $jsonData->tabRenderer->content->sectionListRenderer->contents[0]->itemSectionRenderer->contents;
            }

            $item_count = count($jsonData);

            if ($item_count > 15 || $filterByDuration) {
                $this->fetchItemsFromFromJsonData($jsonData);
            } else {
                $xml = $this->fetchFeed($url_feed);
                if ($xml instanceof \simple_html_dom) {
                    $this->extractItemsFromXmlFeed($xml);
                }
            }
            $this->feedName = 'Playlist: ' . str_replace(' - YouTube', '', $html->find('title', 0)->plaintext);
            usort($this->items, function (array $item1, array $item2): int|float {
                if (! is_int($item1['timestamp']) && ! is_int($item2['timestamp'])) {
                    $item1['timestamp'] = strtotime($item1['timestamp']);
                    $item2['timestamp'] = strtotime($item2['timestamp']);
                }
                return $item2['timestamp'] - $item1['timestamp'];
            });
        } elseif ($search) {
            // search
            $today_filter = 'EgIIAg'; // restrict the upload date to the last 24 hours
            $url_listing = self::URI . '/results?sp=' . $today_filter . '&search_query=' . urlencode($search);
            if (! preg_match("/\b(before|after):/i", $search)) {
                // unless explicitly overridden, a special "after:yyyy-mm-dd" keyword is appended to restrict the upload date to the last 6-30 hours
                $html = $this->fetch($url_listing . urlencode(' after:' . date('Y-m-d', strtotime('-6 hours'))));
            } else {
                $html = $this->fetch($url_listing);
            }
            $jsonData = $this->extractJsonFromHtml($html);
            $jsonData = $jsonData->contents->twoColumnSearchResultsRenderer->primaryContents;
            $jsonData = $jsonData->sectionListRenderer->contents[0]->itemSectionRenderer->contents;
            $this->fetchItemsFromFromJsonData($jsonData);
            $this->feeduri = $url_listing;
            $this->feedName = 'Search: ' . $search;
        } else {
            throwClientException("You must either specify either:\n - YouTube username (?u=...)\n - Channel id (?c=...)\n - Playlist id (?p=...)\n - Search (?s=...)");
        }
    }

    private function fetchVideoDetails(string $videoId, ?string &$author, ?string &$description, ?int &$timestamp): void
    {
        $url = self::URI . "/watch?v={$videoId}";
        $html = $this->fetch($url, true);

        // Skip unavailable videos
        if (str_contains($html->innertext, 'IS_UNAVAILABLE_PAGE')) {
            return;
        }

        $elAuthor = $html->find('span[itemprop=author] > link[itemprop=name]', 0);
        if ($elAuthor !== null) {
            $author = $elAuthor->getAttribute('content');
        }

        $elDatePublished = $html->find('meta[itemprop=datePublished]', 0);
        if ($elDatePublished !== null) {
            $timestamp = strtotime($elDatePublished->getAttribute('content')) ?: null;
        }

        $jsonData = $this->extractJsonFromHtml($html);
        if (! isset($jsonData->contents)) {
            return;
        }

        $jsonData = $jsonData->contents->twoColumnWatchNextResults->results->results->contents ?? null;
        if (! $jsonData) {
            throw new \Exception('Unable to find json data');
        }
        $videoPrimaryInfo = null;
        $videoSecondaryInfo = null;
        foreach ($jsonData as $item) {
            if (isset($item->videoPrimaryInfoRenderer)) {
                $videoPrimaryInfo = $item->videoPrimaryInfoRenderer;
            }
            if (isset($item->videoSecondaryInfoRenderer)) {
                $videoSecondaryInfo = $item->videoSecondaryInfoRenderer;
            }
        }
        if (! $videoSecondaryInfo) {
            throwServerException('Could not find videoSecondaryInfoRenderer. Error at: ' . $videoId);
        }

        // Some watch page variants lack the microdata, fall back to ytInitialData
        if (! $author) {
            $author = $videoSecondaryInfo->owner->videoOwnerRenderer->title->runs[0]->text ?? null;
        }
        if (! $timestamp) {
            // Contains date only, no exact time
            // Examples: Oct 22, 2026 | Premiered Oct 22, 2026 | Streamed live on Oct 22, 2026
            $dateText = $videoPrimaryInfo->dateText->simpleText ?? '';
            if (preg_match('/[A-Z][a-z]{2} \d{1,2}, \d{4}/', $dateText, $matches)) {
                $timestamp = strtotime($matches[0]) ?: null;
            }
        }

        $description = $videoSecondaryInfo->attributedDescription->content ?? '';

        // Default whitespace chars used by trim + non-breaking spaces (https://en.wikipedia.org/wiki/Non-breaking_space)
        $whitespaceChars = " \t\n\r\0\x0B\u{A0}\u{2060}\u{202F}\u{2007}";
        $descEnhancements = $this->ytBridgeGetVideoDescriptionEnhancements($videoSecondaryInfo, $description, self::URI, $whitespaceChars);
        foreach ($descEnhancements as $descEnhancement) {
            if (isset($descEnhancement['url'])) {
                $descBefore = mb_substr($description, 0, $descEnhancement['pos']);
                $descValue = mb_substr($description, $descEnhancement['pos'], $descEnhancement['len']);
                $descAfter = mb_substr($description, $descEnhancement['pos'] + $descEnhancement['len']);

                // Extended trim for the display value of internal links, e.g.:
                // FAVICON • Video Name
                // FAVICON / @ChannelName
                $descValue = trim($descValue, $whitespaceChars . '•/');

                $description = sprintf('%s<a href="%s" target="_blank">%s</a>%s', $descBefore, $descEnhancement['url'], $descValue, $descAfter);
            }
        }
    }

    private function ytBridgeGetVideoDescriptionEnhancements(
        object $videoSecondaryInfo,
        string $descriptionContent,
        string $baseUrl,
        string $whitespaceChars
    ): array {
        $commandRuns = $videoSecondaryInfo->attributedDescription->commandRuns ?? [];
        if (count($commandRuns) <= 0) {
            return [];
        }

        $enhancements = [];

        $boundaryWhitespaceChars = mb_str_split($whitespaceChars);
        $boundaryStartChars = array_merge($boundaryWhitespaceChars, [':', '-', '(']);
        $boundaryEndChars = array_merge($boundaryWhitespaceChars, [',', '.', "'", ')']);
        $hashtagBoundaryEndChars = array_merge($boundaryEndChars, ['#', '-']);

        $descriptionContentLength = mb_strlen($descriptionContent);

        $minPositionOffset = 0;

        $prevStartPosition = 0;
        $totalLength = 0;
        $maxPositionByStartIndex = [];
        foreach (array_reverse($commandRuns) as $commandRun) {
            $endPosition = $commandRun->startIndex + $commandRun->length;
            if ($endPosition < $prevStartPosition) {
                ++$totalLength;
            }
            $totalLength += $commandRun->length;
            $maxPositionByStartIndex[$commandRun->startIndex] = $totalLength;
            $prevStartPosition = $commandRun->startIndex;
        }

        foreach ($commandRuns as $commandRun) {
            $commandMetadata = $commandRun->onTap->innertubeCommand->commandMetadata->webCommandMetadata ?? null;
            if (! isset($commandMetadata)) {
                continue;
            }

            $enhancement = null;

            /*
            $commandRun->startIndex can be offset by few positions in the positive direction
            when some multibyte characters (e.g. emojis, but maybe also others) are used in the plain text video description.
            (probably some difference between php and javascript in handling multibyte characters)
            This loop should correct the position in most cases. It searches for the next word (determined by a set of boundary chars) with the expected length.
            Several safeguards ensure that the correct word is chosen. When a link can not be matched,
            everything will be discarded to prevent corrupting the description.
            Hashtags require a different set of boundary chars.
            */
            $isHashtag = $commandMetadata->webPageType === 'WEB_PAGE_TYPE_BROWSE';
            $prevEnhancement = end($enhancements);
            $minPosition = $prevEnhancement === false ? 0 : $prevEnhancement['pos'] + $prevEnhancement['len'];
            $maxPosition = $descriptionContentLength - $maxPositionByStartIndex[$commandRun->startIndex];
            $position = min($commandRun->startIndex - $minPositionOffset, $maxPosition);
            while ($position >= $minPosition) {
                // The link display value can only ever include a new line at the end (which will be removed further below), never in between.
                $newLinePosition = mb_strpos($descriptionContent, "\n", $position);
                if ($newLinePosition !== false && $newLinePosition < $position + ($commandRun->length - 1)) {
                    $position = $newLinePosition - ($commandRun->length - 1);
                    continue;
                }

                $firstChar = mb_substr($descriptionContent, $position, 1);
                $boundaryStart = mb_substr($descriptionContent, $position - 1, 1);
                $boundaryEndIndex = $position + $commandRun->length;
                $boundaryEnd = mb_substr($descriptionContent, $boundaryEndIndex, 1);

                $boundaryStartIsValid = $position === 0 ||
                    in_array($boundaryStart, $boundaryStartChars) ||
                    ($isHashtag && $firstChar === '#');
                $boundaryEndIsValid = $boundaryEndIndex === $descriptionContentLength ||
                    in_array($boundaryEnd, $isHashtag ? $hashtagBoundaryEndChars : $boundaryEndChars);

                if ($boundaryStartIsValid && $boundaryEndIsValid) {
                    $minPositionOffset = $commandRun->startIndex - $position;
                    $enhancement = [
                        'pos' => $position,
                        'len' => $commandRun->length,
                    ];
                    break;
                }

                $position--;
            }

            if (! isset($enhancement)) {
                $this->logger->debug(sprintf('Position %d cannot be corrected in "%s"', $commandRun->startIndex, substr($descriptionContent, 0, 50) . '...'));
                // Skip to prevent the description from becoming corrupted
                continue;
            }

            // $commandRun->length sometimes incorrectly includes the newline as last char
            $lastChar = mb_substr($descriptionContent, $enhancement['pos'] + $enhancement['len'] - 1, 1);
            if ($lastChar === "\n") {
                --$enhancement['len'];
            }

            $commandUrl = parse_url($commandMetadata->url);
            if (($commandUrl['path'] ?? '') === '/redirect') {
                parse_str($commandUrl['query'], $commandUrlQuery);
                $enhancement['url'] = urldecode($commandUrlQuery['q']);
            } elseif (isset($commandUrl['host'])) {
                $enhancement['url'] = $commandMetadata->url;
            } else {
                $enhancement['url'] = $baseUrl . $commandMetadata->url;
            }

            $enhancements[] = $enhancement;
        }

        if (count($enhancements) !== count($commandRuns)) {
            // At least one link can not be matched. Discard everything to prevent corrupting the description.
            return [];
        }

        // Sort by position in descending order to be able to safely replace values
        return array_reverse($enhancements);
    }

    private function extractItemsFromXmlFeed(\simple_html_dom $xml): void
    {
        $this->feedName = $this->decodeTitle($xml->find('feed > title', 0)->plaintext);

        foreach ($xml->find('entry') as $element) {
            $videoId = str_replace('yt:video:', '', $element->find('id', 0)->plaintext);
            if (str_contains($videoId, 'googleads')) {
                continue;
            }
            $title = $this->decodeTitle($element->find('title', 0)->plaintext);
            $author = $element->find('name', 0)->plaintext;
            $desc = $element->find('media:description', 0)->innertext;
            $desc = htmlspecialchars($desc);
            $desc = nl2br($desc);
            $desc = preg_replace(self::URI_REGEX, '<a href="$1" target="_blank">$1</a> ', $desc);
            $time = strtotime($element->find('published', 0)->plaintext);
            $this->addItem($videoId, $title, $author, $desc, $time);
        }
    }

    private function fetch(string $url, bool $cache = false): \simple_html_dom
    {
        // "SOCS=CAI" pre-accepts all cookies to avoid redirects to "consent.youtube.com".
        $header = ['Accept-Language: en-US', 'Cookie: SOCS=CAI'];
        $ttl = 86400 * 3; // 3d
        $stripNewlines = false;
        if ($cache) {
            return getSimpleHTMLDOMCached($url, $ttl, $header, [], true, true, DEFAULT_TARGET_CHARSET, $stripNewlines);
        }
        return getSimpleHTMLDOM($url, $header, [], true, true, DEFAULT_TARGET_CHARSET, $stripNewlines);
    }

    private function fetchFeed(string $url): ?\simple_html_dom
    {
        try {
            return $this->fetch($url);
        } catch (HttpException $e) {
            // The feeds/videos.xml endpoint returns 404 intermittently, so return no items instead of an error
            if ($e->getCode() === 404) {
                return null;
            }
            throw $e;
        }
    }

    private function extractJsonFromHtml(\simple_html_dom $html): ?object
    {
        // The JSON payload now has the potential to exceed 1 million characters.
        // This hits the default PCRE backtracking limit. Bypassing this by temporarily upping the limit.
        $previousBacktrackLimit = ini_get('pcre.backtrack_limit');
        ini_set('pcre.backtrack_limit', '10000000');
        $scriptRegex = '/var ytInitialData = (.*?);<\/script>/';
        $result = preg_match($scriptRegex, $html, $matches);
        ini_set('pcre.backtrack_limit', $previousBacktrackLimit);
        if (! $result) {
            $this->logger->debug('Could not find ytInitialData');
            return null;
        }
        return json_decode($matches[1]);
    }

    private function fetchItemsFromFromJsonData(?array $jsonData): void
    {
        $minimumDurationSeconds = ($this->getInput('duration_min') ?: -1) * 60;
        $maximumDurationSeconds = ($this->getInput('duration_max') ?: INF) * 60;

        foreach ($jsonData as $item) {
            $wrapper = null;
            if (isset($item->gridVideoRenderer)) {
                $wrapper = $item->gridVideoRenderer;
            } elseif (isset($item->videoRenderer)) {
                $wrapper = $item->videoRenderer;
            } elseif (isset($item->playlistVideoRenderer)) {
                $wrapper = $item->playlistVideoRenderer;
            } elseif (isset($item->richItemRenderer->content->videoRenderer)) {
                $wrapper = $item->richItemRenderer->content->videoRenderer;
            } elseif (isset($item->richItemRenderer->content->lockupViewModel)) {
                // Newer YouTube layout: richItemRenderer can wrap a lockupViewModel rather than a videoRenderer.
                $wrapper = $this->wrapLockupViewModel($item->richItemRenderer->content->lockupViewModel);
                if (! $wrapper instanceof \stdClass) {
                    continue;
                }
            } elseif (isset($item->lockupViewModel)) {
                // Newer YouTube layout: lockupViewModel can also be a direct child of itemSectionRenderer->contents.
                $wrapper = $this->wrapLockupViewModel($item->lockupViewModel);
                if (! $wrapper instanceof \stdClass) {
                    continue;
                }
            } else {
                continue;
            }

            // 01:03:30 | 15:06 | 1:24
            $lengthText = $wrapper->lengthText->simpleText ?? null;
            // 6,875 views
            $viewCount = $wrapper->viewCountText->simpleText ?? null;
            // Dc645M8Het8
            $videoId = $wrapper->videoId;
            // Jumbo frames - transfer more data faster!
            $title = $wrapper->title->runs[0]->text ?? $wrapper->title->accessibility->accessibilityData->label ?? null;
            $author = null;
            $description = $wrapper->descriptionSnippet->runs[0]->text ?? null;
            // 5 days ago | 1 month ago
            $publishedTimeText = $wrapper->publishedTimeText->simpleText ?? $wrapper->videoInfo->runs[2]->text ?? null;
            $timestamp = null;
            if ($publishedTimeText) {
                try {
                    $publicationDate = new \DateTimeImmutable($publishedTimeText);
                    // Hard-code hour, minute and second
                    $publicationDate = $publicationDate->setTime(0, 0, 0);
                    $timestamp = $publicationDate->getTimestamp();
                } catch (\Exception) {
                }
            }

            $durationText = 0;
            if ($lengthText) {
                $durationText = $lengthText;
            } else {
                foreach ($wrapper->thumbnailOverlays as $overlay) {
                    if (isset($overlay->thumbnailOverlayTimeStatusRenderer)) {
                        $durationText = $overlay->thumbnailOverlayTimeStatusRenderer->text;
                        break;
                    }
                }
            }
            if (is_string($durationText)) {
                if (preg_match('/([\d]{1,2})\:([\d]{1,2})\:([\d]{2})/', $durationText)) {
                    $durationText = preg_replace('/([\d]{1,2})\:([\d]{1,2})\:([\d]{2})/', '$1:$2:$3', $durationText);
                } else {
                    $durationText = preg_replace('/([\d]{1,2})\:([\d]{2})/', '00:$1:$2', $durationText);
                }
                sscanf($durationText, '%d:%d:%d', $hours, $minutes, $seconds);
                $duration = $hours * 3600 + $minutes * 60 + $seconds;
                if ($duration < $minimumDurationSeconds || $duration > $maximumDurationSeconds) {
                    continue;
                }
            }
            if (! $description || ! $timestamp) {
                $this->fetchVideoDetails($videoId, $author, $description, $timestamp);
            }
            $this->addItem($videoId, $title, $author, $description, $timestamp);
            if (count($this->items) >= 99) {
                break;
            }
        }
    }

    private function wrapLockupViewModel(object $lockup): ?\stdClass
    {
        $videoId = $lockup->contentId ?? null;
        $title = $lockup->metadata->lockupMetadataViewModel->title->content ?? null;
        if (! $videoId || ! $title) {
            return null;
        }

        if ($this->getInput('skip_members_only')) {
            $rows = $lockup->metadata->lockupMetadataViewModel->metadata->contentMetadataViewModel->metadataRows ?? [];
            foreach ($rows as $row) {
                foreach ($row->badges ?? [] as $badge) {
                    if (($badge->badgeViewModel->badgeStyle ?? null) === 'BADGE_MEMBERS_ONLY') {
                        return null;
                    }
                }
            }
        }

        $wrapper = new \stdClass();
        $wrapper->videoId = $videoId;
        $wrapper->title = (object) [
            'runs' => [
                (object) [
                    'text' => $title,
                ]],
        ];
        $wrapper->thumbnailOverlays = [];

        // Duration sits on a thumbnail badge such as "12:07".
        foreach ($lockup->contentImage->thumbnailViewModel->overlays ?? [] as $overlay) {
            foreach ($overlay->thumbnailBottomOverlayViewModel->badges ?? [] as $badge) {
                $text = $badge->thumbnailBadgeViewModel->text ?? null;
                if (is_string($text) && preg_match('/^\d{1,2}(:\d{2}){1,2}$/', $text)) {
                    $wrapper->lengthText = (object) [
                        'simpleText' => $text,
                    ];
                    break 2;
                }
            }
        }

        return $wrapper;
    }

    private function addItem(string $videoId, ?string $title, ?string $author, ?string $description, int|false|null $timestamp, string $thumbnail = ''): void
    {
        $description = nl2br($description);

        $item = [];
        // This should probably be uid?
        $item['id'] = $videoId;
        $item['title'] = $title;
        $item['author'] = $author ?? '';
        $item['timestamp'] = $timestamp;
        $item['uri'] = self::URI . '/watch?v=' . $videoId;
        if (! $thumbnail) {
            // Fallback to default thumbnail if there aren't any provided.
            $thumbnail = '0';
        }
        $thumbnailUri = str_replace('/www.', '/img.', self::URI) . '/vi/' . $videoId . '/' . $thumbnail . '.jpg';
        $item['content'] = sprintf('<a href="%s"><img src="%s" /></a><br />%s', $item['uri'], $thumbnailUri, $description);
        $this->items[] = $item;
    }

    private function decodeTitle(?string $title): string
    {
        // convert both &#1234; and &quot; to UTF-8
        return html_entity_decode($title, ENT_QUOTES, 'UTF-8');
    }

    public function getURI(): string
    {
        if ($this->getInput('p') !== null) {
            return static::URI . '/playlist?list=' . $this->getInput('p');
        }
        if ($this->feeduri) {
            return $this->feeduri;
        }

        return parent::getURI();
    }

    public function getName(): string
    {
        switch ($this->queriedContext) {
            case 'By username':
            case 'By channel id':
            case 'By custom name':
            case 'By playlist Id':
            case 'Search result':
                return htmlspecialchars_decode($this->feedName) . ' - YouTube';
            default:
                return parent::getName();
        }
    }

    public function getIcon(): string
    {
        if (empty($this->feedIconUrl)) {
            return parent::getIcon();
        }
        return $this->feedIconUrl;
    }
}
