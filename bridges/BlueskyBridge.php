<?php

class BlueskyBridge extends BridgeAbstract
{
    // Initial PR by [RSSBridge contributors](https://github.com/RSS-Bridge/rss-bridge/issues/4058).
    // Modified from [©DIYgod and contributors at RSSHub](https://github.com/DIYgod/RSSHub/tree/master/lib/routes/bsky), MIT License';
    const NAME = 'Bluesky';

    const URI = 'https://bsky.app';

    const DESCRIPTION = 'Fetches posts from Bluesky';

    const MAINTAINER = 'mruac';

    const PARAMETERS = [
        'Posts from a user' => [
            'user_id' => [
                'name' => 'User Handle or DID',
                'type' => 'text',
                'required' => true,
                'exampleValue' => 'did:plc:z72i7hdynmk6r22z27h6tvur',
                'title' => 'ATProto / Bsky.app handle or DID',
            ],
            'feed_filter' => [
                'name' => 'Feed type',
                'type' => 'list',
                'defaultValue' => 'posts_and_author_threads',
                'values' => [
                    'Authored posts / threads and reposts' => 'posts_and_author_threads',
                    'All posts, replies and reposts' => 'posts_with_replies',
                    'Root posts only' => 'posts_no_replies',
                    'Media only' => 'posts_with_media',
                ],
            ],

            'include_reposts' => [
                'name' => 'Include Reposts?',
                'type' => 'checkbox',
                'defaultValue' => 'checked',
            ],

            'include_reply_context' => [
                'name' => 'Include Reply context?',
                'type' => 'checkbox',
            ],

            'verbose_title' => [
                'name' => 'Use verbose feed item titles?',
                'type' => 'checkbox',
            ],
        ],
    ];

    private ?array $profile = null;

    public function getName(): string
    {
        if ($this->profile !== null) {
            if ($this->profile['handle'] === 'handle.invalid') {
                return sprintf('Bluesky - %s', $this->profile['displayName']);
            }
            return sprintf('Bluesky - %s (@%s)', $this->profile['displayName'], $this->profile['handle']);
        }
        return parent::getName();
    }

    public function getURI(): string
    {
        if ($this->profile !== null) {
            if ($this->profile['handle'] === 'handle.invalid') {
                return self::URI . '/profile/' . $this->profile['did'];
            }
            return self::URI . '/profile/' . $this->profile['handle'];
        }
        return parent::getURI();
    }

    public function getIcon(): string
    {
        if ($this->profile !== null) {
            return $this->profile['avatar'] ?? parent::getIcon();
        }
        return parent::getIcon();
    }

    public function getDescription(): string
    {
        if ($this->profile !== null) {
            return $this->profile['description'] ?? parent::getDescription();
        }
        return parent::getDescription();
    }

    /**
     * @param array<string, mixed> $external
     */
    private function parseExternal(array $external, string $did): string
    {
        $description = '';
        $externalUri = $external['uri'];
        $externalTitle = e($external['title']);
        $externalDescription = e($external['description']);
        $thumb = $external['thumb'] ?? null;

        if (preg_match('/http(|s):\/\/media\.tenor\.com/', $externalUri)) {
            // tenor gif embed
            $tenorInterstitial = str_replace('media.tenor.com', 'media1.tenor.com/m', $externalUri);
            $description .= "<figure><a href=\"{$tenorInterstitial}\"><img src=\"{$externalUri}\"/></a><figcaption>{$externalTitle}</figcaption></figure>";
        } else {
            // link embed preview
            $host = parse_url($externalUri)['host'];
            $thumbDesc = $thumb ? ('<img src="https://cdn.bsky.app/img/feed_thumbnail/plain/' . $did . '/' . $thumb['ref']['$link'] . '@jpeg"/>') : '';
            $externalDescription = $externalDescription !== '' ? "<figcaption>({$host}) {$externalDescription}</figcaption>" : '';
            $description .= '<br><blockquote><b><a href="' . $externalUri . '">' . $externalTitle . '</a></b>';
            $description .= '<figure>' . $thumbDesc . $externalDescription . '</figure></blockquote>';
        }
        return $description;
    }

    /**
     * @param array<string, mixed> $record
     */
    private function textToDescription(array $record): string
    {
        if (isset($record['value'])) {
            $record = $record['value'];
        }
        $text = $record['text'];
        $text_copy = $text;
        $text = nl2br(e($text));
        if (isset($record['facets'])) {
            $facets = $record['facets'];
            foreach ($facets as $facet) {
                if ($facet['features'][0]['$type'] === 'app.bsky.richtext.facet#link') {
                    $substring = substr($text_copy, $facet['index']['byteStart'], $facet['index']['byteEnd'] - $facet['index']['byteStart']);
                    $text = str_replace($substring, '<a href="' . $facet['features'][0]['uri'] . '">' . $substring . '</a>', $text);
                }
            }
        }
        return $text;
    }

    public function collectData(): void
    {
        $user_id = $this->getInput('user_id');
        $handle_match = preg_match('/(?:[a-zA-Z]*\.)+([a-zA-Z](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)/', $user_id, $handle_res); // gets the TLD in $handle_match[1]
        $did_match = preg_match('/did:plc:[a-z2-7]{24}/', $user_id); // https://github.com/did-method-plc/did-method-plc#identifier-syntax
        $exclude = ['alt', 'arpa', 'example', 'internal', 'invalid', 'local', 'localhost', 'onion']; // https://en.wikipedia.org/wiki/Top-level_domain#Reserved_domains
        if ($handle_match == true && array_search($handle_res[1], $exclude, true) == false) {
            // valid bsky handle
            $did = $this->resolveHandle($user_id);
        } elseif ($did_match == true) {
            // valid DID
            $did = $user_id;
        } else {
            throwClientException('Invalid ATproto handle or DID provided.');
        }

        $filter = $this->getInput('feed_filter') ?: 'posts_and_author_threads';
        $replyContext = $this->getInput('include_reply_context');
        $includeReposts = $this->getInput('include_reposts');

        $this->profile = $this->getProfile($did);
        $authorFeed = $this->getAuthorFeed($did, $filter);

        foreach ($authorFeed['feed'] as $post) {
            if (! $includeReposts && isset($post['reason']) && str_contains($post['reason']['$type'], 'reasonRepost')) {
                continue;
            }
            $postRecord = $post['post']['record'];

            $item = [];
            $item['uri'] = self::URI . '/profile/' . $this->fallbackAuthor($post['post']['author'], 'url') . '/post/' . explode('app.bsky.feed.post/', $post['post']['uri'])[1];
            $item['title'] = $this->getInput('verbose_title') ? $this->generateVerboseTitle($post) : strtok($postRecord['text'], "\n");
            $item['timestamp'] = strtotime($postRecord['createdAt']);
            $item['author'] = $this->fallbackAuthor($post['post']['author'], 'display');

            $postAuthorDID = $post['post']['author']['did'];
            $postAuthorHandle = $post['post']['author']['handle'] !== 'handle.invalid' ? '<i>@' . $post['post']['author']['handle'] . '</i>' : '';
            $postDisplayName = $post['post']['author']['displayName'] ?? '';
            $postDisplayName = e($postDisplayName);
            $postUri = $item['uri'];

            $url = explode('/', $post['post']['uri']);
            $this->logger->debug('https://bsky.app/profile/' . $url[2] . '/post/' . $url[4]);

            $description = '';
            $description .= '<p>';
            // post
            $description .= $this->getPostDescription(
                $postDisplayName,
                $postAuthorHandle,
                $postUri,
                $postRecord,
                'post'
            );

            if (isset($postRecord['embed']['$type'])) {
                // post link embed
                if ($postRecord['embed']['$type'] === 'app.bsky.embed.external') {
                    $description .= $this->parseExternal($postRecord['embed']['external'], $postAuthorDID);
                } elseif (
                    $postRecord['embed']['$type'] === 'app.bsky.embed.recordWithMedia' &&
                    $postRecord['embed']['media']['$type'] === 'app.bsky.embed.external'
                ) {
                    $description .= $this->parseExternal($postRecord['embed']['media']['external'], $postAuthorDID);
                }

                // post images
                if (
                    $postRecord['embed']['$type'] === 'app.bsky.embed.gallery' || // new in v1.123; hard limit 20 img, vid incl TBD
                    $postRecord['embed']['$type'] === 'app.bsky.embed.images' ||
                    (
                        $postRecord['embed']['$type'] === 'app.bsky.embed.recordWithMedia' &&
                    $postRecord['embed']['media']['$type'] === 'app.bsky.embed.images'
                    )
                ) {
                    $images = $post['post']['embed']['items'] ?? $post['post']['embed']['images'] ?? $post['post']['embed']['media']['images'];
                    foreach ($images as $image) {
                        $description .= $this->getPostImageDescription($image);
                    }
                }

                // post video
                if (
                    $postRecord['embed']['$type'] === 'app.bsky.embed.video' ||
                    (
                        $postRecord['embed']['$type'] === 'app.bsky.embed.recordWithMedia' &&
                        $postRecord['embed']['media']['$type'] === 'app.bsky.embed.video'
                    )
                ) {
                    $description .= $this->getPostVideoDescription(
                        $postRecord['embed']['video'] ?? $postRecord['embed']['media']['video'],
                        $postAuthorDID
                    );
                }
            }
            $description .= '</p>';

            // quote post
            if (
                isset($postRecord['embed']) &&
                (
                    $postRecord['embed']['$type'] === 'app.bsky.embed.record' ||
                    $postRecord['embed']['$type'] === 'app.bsky.embed.recordWithMedia'
                ) &&
                isset($post['post']['embed']['record'])
            ) {
                $description .= '<p>';
                $quotedRecord = $post['post']['embed']['record']['record'] ?? $post['post']['embed']['record'];

                if (isset($quotedRecord['notFound']) && $quotedRecord['notFound']) { // deleted post
                    $description .= 'Quoted post deleted.';
                } elseif (isset($quotedRecord['detached']) && $quotedRecord['detached']) { // detached quote
                    $uri_explode = explode('/', $quotedRecord['uri']);
                    $uri_reconstructed = self::URI . '/profile/' . $uri_explode[2] . '/post/' . $uri_explode[4];
                    $description .= '<a href="' . $uri_reconstructed . '">Quoted post detached.</a>';
                } elseif (isset($quotedRecord['blocked']) && $quotedRecord['blocked']) { // blocked by quote author
                    $description .= 'Author of quoted post has blocked OP.';
                } elseif (
                    ($quotedRecord['$type'] ?? '') === 'app.bsky.feed.defs#generatorView' ||
                    ($quotedRecord['$type'] ?? '') === 'app.bsky.graph.defs#listView'
                ) {
                    $description .= $this->getListFeedDescription($quotedRecord);
                } elseif (
                    ($quotedRecord['$type'] ?? '') === 'app.bsky.graph.starterpack' ||
                    ($quotedRecord['$type'] ?? '') === 'app.bsky.graph.defs#starterPackViewBasic'
                ) {
                    $description .= $this->getStarterPackDescription($post['post']['embed']['record']);
                } else {
                    $quotedAuthorDid = $quotedRecord['author']['did'];
                    $quotedDisplayName = $quotedRecord['author']['displayName'] ?? '';
                    $quotedDisplayName = e($quotedDisplayName);
                    $quotedAuthorHandle = $quotedRecord['author']['handle'] !== 'handle.invalid' ? '<i>@' . $quotedRecord['author']['handle'] . '</i>' : '';

                    $parts = explode('/', $quotedRecord['uri']);
                    $quotedPostId = end($parts);
                    $quotedPostUri = self::URI . '/profile/' . $this->fallbackAuthor($quotedRecord['author'], 'url') . '/post/' . $quotedPostId;

                    // quoted post - post
                    $description .= $this->getPostDescription(
                        $quotedDisplayName,
                        $quotedAuthorHandle,
                        $quotedPostUri,
                        $quotedRecord,
                        'quote'
                    );

                    if (isset($quotedRecord['value']['embed']['$type'])) {
                        // quoted post - post link embed
                        if ($quotedRecord['value']['embed']['$type'] === 'app.bsky.embed.external') {
                            $description .= $this->parseExternal($quotedRecord['value']['embed']['external'], $quotedAuthorDid);
                        }

                        // quoted post - post video
                        if (
                            $quotedRecord['value']['embed']['$type'] === 'app.bsky.embed.video' ||
                            (
                                $quotedRecord['value']['embed']['$type'] === 'app.bsky.embed.recordWithMedia' &&
                                $quotedRecord['value']['embed']['media']['$type'] === 'app.bsky.embed.video'
                            )
                        ) {
                            $description .= $this->getPostVideoDescription(
                                $quotedRecord['value']['embed']['video'] ?? $quotedRecord['value']['embed']['media']['video'],
                                $quotedAuthorDid
                            );
                        }

                        // quoted post - post images
                        if (
                            $quotedRecord['value']['embed']['$type'] === 'app.bsky.embed.gallery' ||
                            $quotedRecord['value']['embed']['$type'] === 'app.bsky.embed.images' ||
                            (
                                $quotedRecord['value']['embed']['$type'] === 'app.bsky.embed.recordWithMedia' &&
                            $quotedRecord['value']['embed']['media']['$type'] === 'app.bsky.embed.images'
                            )
                        ) {
                            foreach ($quotedRecord['embeds'] as $embed) {
                                if (
                                    $embed['$type'] === 'app.bsky.embed.gallery#view' || // ['items']
                                    $embed['$type'] === 'app.bsky.embed.images#view' || // ['images']
                                    ($embed['$type'] === 'app.bsky.embed.recordWithMedia#view' && $embed['media']['$type'] === 'app.bsky.embed.images#view') // ['media']['images']
                                ) {
                                    $images = $embed['items'] ?? $embed['images'] ?? $embed['media']['images'];
                                    foreach ($images as $image) {
                                        $description .= $this->getPostImageDescription($image);
                                    }
                                }
                            }
                        }
                    }
                }
                $description .= '</p>';
            }

            // reply
            if ($replyContext && isset($post['reply']) && isset($post['reply']['parent'])) {
                $replyPost = $post['reply']['parent'];
                $description .= '<hr/>';
                $description .= '<p>';

                if (isset($replyPost['notFound']) && $replyPost['notFound']) { // deleted post
                    $description .= 'Replied to post was deleted.';
                } elseif (isset($replyPost['blocked']) && $replyPost['blocked']) { // blocked by quote author
                    $description .= 'Author of replied to post has blocked OP.';
                } else {
                    $replyPostRecord = $replyPost['record'];
                    $replyPostAuthorDID = $replyPost['author']['did'];
                    $replyPostAuthorHandle = $replyPost['author']['handle'] !== 'handle.invalid' ? '<i>@' . $replyPost['author']['handle'] . '</i>' : '';
                    $replyPostDisplayName = $replyPost['author']['displayName'] ?? '';
                    $replyPostDisplayName = e($replyPostDisplayName);
                    $replyPostUri = self::URI . '/profile/' . $this->fallbackAuthor($replyPost['author'], 'url') . '/post/' . explode('app.bsky.feed.post/', $replyPost['uri'])[1];

                    // reply post
                    $description .= $this->getPostDescription(
                        $replyPostDisplayName,
                        $replyPostAuthorHandle,
                        $replyPostUri,
                        $replyPostRecord,
                        'reply'
                    );

                    if (isset($replyPostRecord['embed']['$type'])) {
                        // post link embed
                        if ($replyPostRecord['embed']['$type'] === 'app.bsky.embed.external') {
                            $description .= $this->parseExternal($replyPostRecord['embed']['external'], $replyPostAuthorDID);
                        } elseif (
                            $replyPostRecord['embed']['$type'] === 'app.bsky.embed.recordWithMedia' &&
                            $replyPostRecord['embed']['media']['$type'] === 'app.bsky.embed.external'
                        ) {
                            $description .= $this->parseExternal($replyPostRecord['embed']['media']['external'], $replyPostAuthorDID);
                        }

                        // post images
                        if (
                            $replyPostRecord['embed']['$type'] === 'app.bsky.embed.gallery' ||
                            $replyPostRecord['embed']['$type'] === 'app.bsky.embed.images' ||
                            (
                                $replyPostRecord['embed']['$type'] === 'app.bsky.embed.recordWithMedia' &&
                            $replyPostRecord['embed']['media']['$type'] === 'app.bsky.embed.images'
                            )
                        ) {
                            $images = $replyPost['embed']['items'] ?? $replyPost['embed']['images'] ?? $replyPost['embed']['media']['images'];
                            foreach ($images as $image) {
                                $description .= $this->getPostImageDescription($image);
                            }
                        }

                        // post video
                        if (
                            $replyPostRecord['embed']['$type'] === 'app.bsky.embed.video' ||
                            (
                                $replyPostRecord['embed']['$type'] === 'app.bsky.embed.recordWithMedia' &&
                                $replyPostRecord['embed']['media']['$type'] === 'app.bsky.embed.video'
                            )
                        ) {
                            $description .= $this->getPostVideoDescription(
                                $replyPostRecord['embed']['video'] ?? $replyPostRecord['embed']['media']['video'],
                                $replyPostAuthorDID
                            );
                        }
                    }
                    $description .= '</p>';

                    // quote post
                    if (
                        isset($replyPostRecord['embed']) &&
                        ($replyPostRecord['embed']['$type'] === 'app.bsky.embed.record' || $replyPostRecord['embed']['$type'] === 'app.bsky.embed.recordWithMedia') &&
                        isset($replyPost['embed']['record'])
                    ) {
                        $description .= '<p>';
                        $replyQuotedRecord = $replyPost['embed']['record']['record'] ?? $replyPost['embed']['record'];

                        if (isset($replyQuotedRecord['notFound']) && $replyQuotedRecord['notFound']) { // deleted post
                            $description .= 'Quoted post deleted.';
                        } elseif (isset($replyQuotedRecord['detached']) && $replyQuotedRecord['detached']) { // detached quote
                            $uri_explode = explode('/', $replyQuotedRecord['uri']);
                            $uri_reconstructed = self::URI . '/profile/' . $uri_explode[2] . '/post/' . $uri_explode[4];
                            $description .= '<a href="' . $uri_reconstructed . '">Quoted post detached.</a>';
                        } elseif (isset($replyQuotedRecord['blocked']) && $replyQuotedRecord['blocked']) { // blocked by quote author
                            $description .= 'Author of quoted post has blocked OP.';
                        } elseif (
                            ($replyQuotedRecord['$type'] ?? '') === 'app.bsky.feed.defs#generatorView' ||
                            ($replyQuotedRecord['$type'] ?? '') === 'app.bsky.graph.defs#listView'
                        ) {
                            $description .= $this->getListFeedDescription($replyQuotedRecord);
                        } elseif (
                            ($replyQuotedRecord['$type'] ?? '') === 'app.bsky.graph.starterpack' ||
                            ($replyQuotedRecord['$type'] ?? '') === 'app.bsky.graph.defs#starterPackViewBasic'
                        ) {
                            $description .= $this->getStarterPackDescription($replyPost['embed']['record']);
                        } else {
                            $quotedAuthorDid = $replyQuotedRecord['author']['did'];
                            $quotedDisplayName = $replyQuotedRecord['author']['displayName'] ?? '';
                            $quotedDisplayName = e($quotedDisplayName);
                            $quotedAuthorHandle = $replyQuotedRecord['author']['handle'] !== 'handle.invalid' ? '<i>@' . $replyQuotedRecord['author']['handle'] . '</i>' : '';

                            $parts = explode('/', $replyQuotedRecord['uri']);
                            $quotedPostId = end($parts);
                            $quotedPostUri = self::URI . '/profile/' . $this->fallbackAuthor($replyQuotedRecord['author'], 'url') . '/post/' . $quotedPostId;

                            // quoted post - post
                            $description .= $this->getPostDescription(
                                $quotedDisplayName,
                                $quotedAuthorHandle,
                                $quotedPostUri,
                                $replyQuotedRecord,
                                'quote'
                            );

                            if (isset($replyQuotedRecord['value']['embed']['$type'])) {
                                // quoted post - post link embed
                                if ($replyQuotedRecord['value']['embed']['$type'] === 'app.bsky.embed.external') {
                                    $description .= $this->parseExternal($replyQuotedRecord['value']['embed']['external'], $quotedAuthorDid);
                                }

                                // quoted post - post video
                                if (
                                    $replyQuotedRecord['value']['embed']['$type'] === 'app.bsky.embed.video' ||
                                    (
                                        $replyQuotedRecord['value']['embed']['$type'] === 'app.bsky.embed.recordWithMedia' &&
                                        $replyQuotedRecord['value']['embed']['media']['$type'] === 'app.bsky.embed.video'
                                    )
                                ) {
                                    $description .= $this->getPostVideoDescription(
                                        $replyQuotedRecord['value']['embed']['video'] ?? $replyQuotedRecord['value']['embed']['media']['video'],
                                        $quotedAuthorDid
                                    );
                                }

                                // quoted post - post images
                                if (
                                    $replyQuotedRecord['value']['embed']['$type'] === 'app.bsky.embed.gallery' ||
                                    $replyQuotedRecord['value']['embed']['$type'] === 'app.bsky.embed.images' ||
                                    (
                                        $replyQuotedRecord['value']['embed']['$type'] === 'app.bsky.embed.recordWithMedia' &&
                                    $replyQuotedRecord['value']['embed']['media']['$type'] === 'app.bsky.embed.images'
                                    )
                                ) {
                                    foreach ($replyQuotedRecord['embeds'] as $embed) {
                                        if (
                                            $embed['$type'] === 'app.bsky.embed.gallery#view' ||
                                            $embed['$type'] === 'app.bsky.embed.images#view' ||
                                            ($embed['$type'] === 'app.bsky.embed.recordWithMedia#view' && $embed['media']['$type'] === 'app.bsky.embed.images#view')
                                        ) {
                                            $images = $embed['items'] ?? $embed['images'] ?? $embed['media']['images'];
                                            foreach ($images as $image) {
                                                $description .= $this->getPostImageDescription($image);
                                            }
                                        }
                                    }
                                }
                            }
                        }
                        $description .= '</p>';
                    }
                }
            }

            $item['content'] = $description;
            $this->items[] = $item;
        }
    }

    /**
     * @param array<string, mixed> $video
     */
    private function getPostVideoDescription(array $video, string $authorDID): string
    {
        // https://video.bsky.app/watch/$did/$cid/thumbnail.jpg
        $videoCID = $video['ref']['$link'];
        $videoMime = $video['mimeType'];
        $thumbnail = "poster=\"https://video.bsky.app/watch/{$authorDID}/{$videoCID}/thumbnail.jpg\"";
        $videoURL = "https://bsky.social/xrpc/com.atproto.sync.getBlob?did={$authorDID}&cid={$videoCID}";
        return "<figure><video loop {$thumbnail} preload=\"none\" controls src=\"{$videoURL}\" type=\"{$videoMime}\"/></figure>";
    }

    /**
     * @param array<string, mixed> $image
     */
    private function getPostImageDescription(array $image): string
    {
        $thumbnailUrl = $image['thumb'] ?? $image['thumbnail'];
        $fullsizeUrl = $image['fullsize'];
        $alt = (string) $image['alt'] !== '' ? '<figcaption>' . e($image['alt']) . '</figcaption>' : '';
        return "<figure><a href=\"{$fullsizeUrl}\"><img src=\"{$thumbnailUrl}\"></a>{$alt}</figure>";
    }

    /**
     * @param array<string, mixed> $postRecord
     */
    private function getPostDescription(
        string $postDisplayName,
        string $postAuthorHandle,
        string $postUri,
        array $postRecord,
        string $type
    ): string {
        $description = '';
        if ($type === 'quote') {
            // Quoted post/reply from bbb @bbb.com:
            $postType = isset($postRecord['reply']) ? 'reply' : 'post';
            $description .= "<a href=\"{$postUri}\">Quoted {$postType}</a> from <b>{$postDisplayName}</b> {$postAuthorHandle}:<br>";
        } elseif ($type === 'reply') {
            // Replying to aaa @aaa.com's post/reply:
            $postType = isset($postRecord['reply']) ? 'reply' : 'post';
            $description .= "Replying to <b>{$postDisplayName}</b> {$postAuthorHandle}'s <a href=\"{$postUri}\">{$postType}</a>:<br>";
        } else {
            // aaa @aaa.com posted/replied:
            $postType = isset($postRecord['reply']) ? 'replied' : 'posted';
            $description .= "<b>{$postDisplayName}</b> {$postAuthorHandle} <a href=\"{$postUri}\">{$postType}</a>:<br>";
        }
        $description .= $this->textToDescription($postRecord);
        return $description;
    }

    // used if handle verification fails, fallsback to displayName or DID depending on context.
    /**
     * @param array<string, mixed> $author
     */
    private function fallbackAuthor(array $author, string $reason): string
    {
        if ($author['handle'] === 'handle.invalid') {
            switch ($reason) {
                case 'url':
                    return $author['did'];
                case 'display':
                    $displayName = $author['displayName'] ?? '';
                    return e($displayName);
            }
        }
        return $author['handle'];
    }

    /**
     * @param array<string, mixed> $post
     */
    private function generateVerboseTitle(array $post): string
    {
        // use "Post by A, replying to B, quoting C" instead of post contents
        $title = '';
        if (isset($post['reason']) && str_contains($post['reason']['$type'], 'reasonRepost')) {
            $title .= 'Repost by ' . $this->fallbackAuthor($post['reason']['by'], 'display');
            if (isset($post['reply'])) {
                $title .= ', reply by ';
            } else {
                $title .= ', post by ';
            }
            $title .= $this->fallbackAuthor($post['post']['author'], 'display');
        } else {
            if (isset($post['reply'])) {
                $title .= 'Reply by ' . $this->fallbackAuthor($post['post']['author'], 'display');
            } else {
                $title .= 'Post by ' . $this->fallbackAuthor($post['post']['author'], 'display');
            }
        }

        if (isset($post['reply'])) {
            if (isset($post['reply']['parent']['blocked'])) {
                $replyAuthor = 'blocked user';
            } elseif (isset($post['reply']['parent']['notFound'])) {
                $replyAuthor = 'deleted post';
            } else {
                $replyAuthor = $this->fallbackAuthor($post['reply']['parent']['author'], 'display');
            }
            $title .= ', replying to ' . $replyAuthor;
        }

        if (
            isset($post['post']['embed']) &&
            isset($post['post']['embed']['record']) &&
            // if not starter pack, feed or list
            ($post['post']['embed']['record']['$type'] ?? '') !== 'app.bsky.feed.defs#generatorView' &&
            ($post['post']['embed']['record']['$type'] ?? '') !== 'app.bsky.graph.defs#listView' &&
            ($post['post']['embed']['record']['$type'] ?? '') !== 'app.bsky.graph.defs#starterPackViewBasic'
        ) {
            if (isset($post['post']['embed']['record']['blocked'])) {
                $quotedAuthor = 'blocked user';
            } elseif (isset($post['post']['embed']['record']['notFound'])) {
                $quotedAuthor = 'deleted psost';
            } elseif (isset($post['post']['embed']['record']['detached'])) {
                $quotedAuthor = 'detached post';
            } else {
                $quotedAuthor = $this->fallbackAuthor($post['post']['embed']['record']['record']['author'] ?? $post['post']['embed']['record']['author'], 'display');
            }
            $title .= ', quoting ' . $quotedAuthor;
        }
        return $title;
    }

    private function resolveHandle(?string $handle): string
    {
        $uri = 'https://public.api.bsky.app/xrpc/com.atproto.identity.resolveHandle?handle=' . urlencode($handle);
        $response = $this->cache->get($uri) ?? json_decode(getContents($uri), true);
        if (isset($response['did'])) {
            $this->cache->set($uri, $response, 7 * 24 * 60 * 60);
        }
        return $response['did'];
    }

    private function getProfile(string $did): ?array
    {
        $uri = 'https://public.api.bsky.app/xrpc/app.bsky.actor.getProfile?actor=' . urlencode($did);
        $response = $this->cache->get($uri) ?? json_decode(getContents($uri), true);
        if (($response['did'] ?? null) === $did) {
            $this->cache->set($uri, $response);
        }
        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    private function getAuthorFeed(string $did, string $filter): mixed
    {
        $uri = 'https://public.api.bsky.app/xrpc/app.bsky.feed.getAuthorFeed?actor=' . urlencode($did) . '&filter=' . urlencode($filter) . '&limit=30';

        $this->logger->debug($uri);
        return json_decode(getContents($uri), true);
    }

    // Embed for generated feeds and lists
    /**
     * @param array<string, mixed> $record
     */
    private function getListFeedDescription(array $record): string
    {
        $feedViewAvatar = isset($record['avatar']) ? '<img src="' . preg_replace('/\/img\/avatar\//', '/img/avatar_thumbnail/', $record['avatar']) . '">' : '';
        $feedViewName = e($record['displayName'] ?? $record['name']);
        $feedViewDescription = e($record['description'] ?? '');
        $authorDisplayName = e($record['creator']['displayName']);
        $authorHandle = e($record['creator']['handle']);
        $likeCount = isset($record['likeCount']) ? '<br>Liked by ' . e($record['likeCount']) . ' users' : '';
        preg_match('/\/([^\/]+)$/', $record['uri'], $matches);
        if (($record['purpose'] ?? '') === 'app.bsky.graph.defs#modlist') {
            $typeURL = '/lists/';
            $typeDesc = 'moderation list';
        } elseif (($record['purpose'] ?? '') === 'app.bsky.graph.defs#curatelist') {
            $typeURL = '/lists/';
            $typeDesc = 'list';
        } else {
            $typeURL = '/feed/';
            $typeDesc = 'feed';
        }
        $uri = e('https://bsky.app/profile/' . $record['creator']['did'] . $typeURL . $matches[1]);

        return <<<END
<blockquote>
<b><a href="{$uri}">{$feedViewName}</a></b><br/>
Bluesky {$typeDesc} by <b>{$authorDisplayName}</b> <i>@{$authorHandle}</i>
<figure>
{$feedViewAvatar}
<figcaption>{$feedViewDescription}{$likeCount}</figcaption>
</figure>
</blockquote>
END;
    }

    /**
     * @param array<string, mixed> $record
     */
    private function getStarterPackDescription(array $record): string
    {
        if (! isset($record['record'])) {
            return 'Failed to get starter pack information.';
        }
        $starterpackRecord = $record['record'];
        $starterpackName = e($starterpackRecord['name']);
        $starterpackDescription = e($starterpackRecord['description']);
        $creatorDisplayName = e($record['creator']['displayName'] ?? '');
        $creatorHandle = e($record['creator']['handle']);
        preg_match('/\/([^\/]+)$/', $starterpackRecord['list'], $matches);
        $uri = e('https://bsky.app/starter-pack/' . $record['creator']['did'] . '/' . $matches[1]);
        return <<<END
<blockquote>
<b><a href="{$uri}">{$starterpackName}</a></b><br/>
Bluesky starter pack by <b>{$creatorDisplayName}</b> <i>@{$creatorHandle}</i><br/>
{$starterpackDescription}
</blockquote>
END;
    }
}
