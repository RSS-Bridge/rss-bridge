<?php

declare(strict_types=1);

class TeltarifBridge extends FeedExpander
{
    const MAINTAINER = 'redcluster';
    const NAME = 'Teltarif.de News';
    const URI = 'https://www.teltarif.de';
    const CACHE_TIMEOUT = 3600; // 1h
    const DESCRIPTION = 'Returns all news with full text without ads';
    const PARAMETERS = [[
        'category' => [
            'name' => 'Category',
            'type' => 'list',
            'values' => [
                'Alle News'             => 'https://www.teltarif.de/feed/news/20.rss2',
                'Festnetz-News'         => 'https://www.teltarif.de/feed/news/festnetz/20.rss2',
                'Internet News'         => 'https://www.teltarif.de/feed/news/internet/20.rss2',
                'Mobilfunk News'        => 'https://www.teltarif.de/feed/news/mobilfunk/20.rss2',
                'Handy & Co. News'      => 'https://www.teltarif.de/feed/news/handy/20.rss2',
                'Broadcast News'        => 'https://www.teltarif.de/feed/news/r/20.rss2',
                'Mobile Computing News' => 'https://www.teltarif.de/feed/news/mobilecomputing/20.rss2',
            ],
        ],
        'limit' => [
            'name' => 'Limit',
            'type' => 'number',
            'required' => false,
            'title' => 'Specify number of full articles to return',
            'defaultValue' => 5,
        ],
    ]];

    private const CACHE_TIMEOUT_ARTICLE = 43200; // 12h
    private int $maxItems = 5;

    public function collectData(): void
    {
        $this->maxItems = (int)($this->getInput('limit') ?: 5);
        $this->collectExpandableDatas($this->getInput('category'), 20);
    }

    protected function parseItem(array $item): ?array
    {
        $title = $item['title'] ?? '';
        if (count($this->items) >= $this->maxItems || strpos($title, 'ANZEIGE') === 0) {
            return null;
        }

        $item['uri'] = str_replace('https://www.teltarif.de/nr0/', 'https://www.teltarif.de/', $item['uri']);
        $item['uid'] = $item['uri'];

        $html = $this->fetchArticleHtml($item['uri']);
        if ($html === '') {
            return $item;
        }

        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        $xpath = new DOMXPath($doc);

        if (
            $xpath->query('//*[@id="ttAffiDisc"]')->length > 0 ||
            $xpath->query('//*[@id="LxTaglist"]//a[@href="/tag/schnaeppchen/"]')->length > 0
        ) {
            return null;
        }

        $authorNode = $xpath->query('//address')->item(0);
        if ($authorNode) {
            $item['author'] = trim((string)preg_replace('/^Von\s+/i', '', $authorNode->textContent));
        }

        $content = '';

        $abstractQuery = '//div[contains(concat(" ", normalize-space(@class), " "), " abstract ")]';
        $abstractNode = $xpath->query($abstractQuery)->item(0);
        if ($abstractNode) {
            $content .= $this->getInnerHtml($doc, $abstractNode) . "<br>\n<br>\n";
        }

        $thumbnail = $item['enclosures'][0]['url'] ?? null;
        if ($thumbnail) {
            $content .= sprintf('<img src="%s"><br>', $thumbnail);
            $item['thumbnail'] = $thumbnail;
        }

        $artNode = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " art ")]')->item(0);
        if ($artNode) {
            // Skripte, Werbe-Container, Widgets und Bildunterschriften vorab entfernen
            $adConditions = implode(' or ', [
                'contains(@class, "ttAffiBoxWrapper")',
                'contains(@class, "bf-banner")',
                'contains(@class, "noprint")',
                'contains(@class, "ttCopyAni")',
                '@role="figure"',
            ]);
            $removeQuery = sprintf(
                './/script | .//style | .//noscript | .//aside | .//table | .//*[%s]',
                $adConditions
            );
            foreach ($xpath->query($removeQuery, $artNode) as $adNode) {
                if ($adNode->parentNode) {
                    $adNode->parentNode->removeChild($adNode);
                }
            }

            // Affiliate-Links in normalen Text umwandeln
            $affiConditions = implode(' or ', [
                'contains(@class, "ttAffiLink")',
                'contains(@class, "affiliate-link")',
                'contains(@rel, "sponsored")',
            ]);
            $affiQuery = sprintf('.//a[%s]', $affiConditions);
            foreach ($xpath->query($affiQuery, $artNode) as $affiLink) {
                if ($affiLink->parentNode) {
                    $textNode = $doc->createTextNode($affiLink->textContent);
                    $affiLink->parentNode->replaceChild($textNode, $affiLink);
                }
            }

            // Zusammenhängende lose Text- und Inline-Knoten (z. B. nach <div> oder </BLOCKQUOTE>) in <p> bündeln
            $inlineTags = ['a', 'span', 'b', 'strong', 'i', 'em', 'u', 'br', 'sub', 'sup', 'code'];
            $currentP = null;
            foreach (iterator_to_array($artNode->childNodes) as $node) {
                $isText = $node->nodeType === XML_TEXT_NODE;
                $isInline = $node->nodeType === XML_ELEMENT_NODE
                    && in_array(strtolower($node->nodeName), $inlineTags, true);

                if ($isText || $isInline) {
                    if ($currentP === null) {
                        if ($isText && trim($node->textContent) === '') {
                            continue;
                        }
                        $currentP = $doc->createElement('p');
                        $artNode->insertBefore($currentP, $node);
                    }
                    $currentP->appendChild($node);
                } else {
                    $currentP = null;
                }
            }

            $blocks = $xpath->query('.//p | .//h2 | .//h3 | .//blockquote', $artNode);
            $lastIndex = $blocks->length - 1;

            foreach ($blocks as $index => $child) {
                $tag = strtolower($child->nodeName);
                $plain = trim($child->textContent);

                // Eigenwerbungs-Absätze & interne Crosslinks überspringen
                $promoQuery = './/a[starts-with(@href, "/blackfriday/") or starts-with(@href, "/tarifcheck/")]';
                if (
                    $xpath->query($promoQuery, $child)->length > 0 ||
                    preg_match('/^(Auch interessant|Mehr zum Thema|Lesen Sie auch)\s*:/iu', $plain)
                ) {
                    continue;
                }

                // Redaktionellen Weiterlese-Teaser am Artikelende (<P> ohne Klasse mit Artikel-Link) überspringen
                if (
                    $index === $lastIndex &&
                    $tag === 'p' &&
                    !$child->hasAttribute('class') &&
                    $xpath->query('.//a[contains(@href, "/news/")]', $child)->length > 0
                ) {
                    continue;
                }

                $inner = trim($this->getInnerHtml($doc, $child));
                if ($inner !== '') {
                    $content .= sprintf("<%s>%s</%s>\n", $tag, $inner, $tag);
                }
            }
        }

        if ($content !== '') {
            $item['content'] = str_replace(['&#173;', "\u{00AD}"], '', $content);
        }

        $item['enclosures'] = [];

        return $item;
    }

    private function fetchArticleHtml(string $uri): string
    {
        $cacheKey = 'teltarif_' . md5($uri);
        $cached = $this->loadCacheValue($cacheKey, self::CACHE_TIMEOUT_ARTICLE);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $html = getContents($uri);
        if ($html === '') {
            return '';
        }

        if (!mb_check_encoding($html, 'UTF-8')) {
            $html = mb_convert_encoding($html, 'UTF-8', 'CP1252');
        }
        $html = (string)preg_replace('/charset=["\']?iso-8859-1["\']?/i', 'charset="UTF-8"', $html);

        $this->saveCacheValue($cacheKey, $html);

        return $html;
    }

    private function getInnerHtml(DOMDocument $doc, DOMNode $node): string
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            $html .= $doc->saveHTML($child);
        }
        return $html;
    }
}
