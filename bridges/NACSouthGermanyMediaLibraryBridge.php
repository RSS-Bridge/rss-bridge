<?php

class NACSouthGermanyMediaLibraryBridge extends BridgeAbstract
{
    private const BASE_URI = 'https://nak-sued.de';

    const NAME = 'NAK Süd Mediathek';

    const DESCRIPTION = 'RSS Feed für die Runkfunkbeiträge der NAK Süd auf Bayern 2 und SWR 1.
         (Technical note: This bridge might not work on certain server instances because of blacklisted IP ranges to the website.)';

    const URI = self::BASE_URI . '/mediathek';

    const MAINTAINER = 'R3dError';

    const CACHE_TIMEOUT = 7200;

    private const BAYERN2_ROOT_URI = self::BASE_URI . '/mediathek/rundfunksendungen-auf-bayern-2/aktuelle-sendungen';

    private const SWR1_ROOT_URI = self::BASE_URI . '/mediathek/rundfunksendungen-auf-swr1/aktuelle-sendungen';

    private const MONTHS = [
        'Januar' => 1,
        'Februar' => 2,
        'März' => 3,
        'April' => 4,
        'Mai' => 5,
        'Juni' => 6,
        'Juli' => 7,
        'August' => 8,
        'September' => 9,
        'Oktober' => 10,
        'November' => 11,
        'Dezember' => 12,
    ];

    public function getIcon(): string
    {
        return 'https://nak-sued.de/static/themes/sued/images/logo.png';
    }

    private function parseTimestamp(string $title): string
    {
        if (preg_match('/([0-9]+)\.\s*([^\s]+)\s*([0-9]+)/', $title, $matches)) {
            $day = $matches[1];
            $month = self::MONTHS[$matches[2]];
            $year = $matches[3];
            return $year . '-' . $month . '-' . $day;
        }
        return '';
    }

    /**
     * @param array<string, mixed> $item
     */
    private static function collectDataForSWR1(simple_html_dom_node $parent, array $item): array
    {
        # Find link
        $sourceURI = $parent->find('a', 1)->href;
        $item['enclosures'] = [self::BASE_URI . $sourceURI];

        # Add time to timestamp
        if ($item['timestamp'] !== '') {
            $item['timestamp'] .= ' 07:27';
        }

        # Find author
        if (preg_match('/\((.*?)\)/', html_entity_decode($item['content']), $matches)) {
            $item['author'] = $matches[1];
        }

        return $item;
    }

    /**
     * @param array<string, mixed> $item
     */
    private static function collectDataForBayern2(simple_html_dom_node $parent, array $item): array
    {
        # Find link
        $relativeURICode = $parent->find('a', 0)->onclick;
        if (preg_match('/window\.open\(\'([^\']*)\'/', $relativeURICode, $matches)) {
            $playerDom = getSimpleHTMLDOMCached(self::BASE_URI . $matches[1]);
            $sourceURI = $playerDom->find('source', 0)->src;
            $item['enclosures'] = [self::BASE_URI . $sourceURI];
        }

        # Add time to timestamp
        if ($item['timestamp'] !== '') {
            $item['timestamp'] .= ' 06:45';
        }

        return $item;
    }

    /**
     * @param array<int, object|string> $customizeItemCall
     */
    private function collectDataInList(\simple_html_dom $page, array $customizeItemCall): void
    {
        foreach ($page->find('div.flex-columns.entry') as $parent) {
            # Find title
            $title = trim($parent->find('h2', 0)->find('text', 0)->plaintext);

            # Find content
            $contentBlock = $parent->find('div')[2];
            $content = '';
            foreach ($contentBlock->find('li,p') as $li) {
                $content .= '<p>' . $li->plaintext . '</p>';
            }

            $item = [
                'title' => $title,
                'content' => $content,
                'timestamp' => $this->parseTimestamp($title),
            ];
            $this->items[] = $customizeItemCall($parent, $item);
        }
    }

    /**
     * Collect the current broadcasts plus the most recent yearly archive.
     * Crawling every yearly archive page triggers the site's rate limit (HTTP 429).
     *
     * @param array<int, object|string> $customizeItemCall
     */
    private function collectDataFromCurrentAndLastYear(string $rootURI, array $customizeItemCall): void
    {
        $rootPage = getSimpleHTMLDOM($rootURI);
        $this->collectDataInList($rootPage, $customizeItemCall);

        # Find the newest year in the archive filter (links look like "...?year=2025")
        $lastYearURI = null;
        $lastYear = 0;
        $filter = $rootPage->find('div.flex-columns.inner_filter', 0);
        if ($filter) {
            foreach ($filter->find('a') as $link) {
                if (preg_match('/[?&]year=([0-9]{4})/', $link->href, $matches) && (int) $matches[1] > $lastYear) {
                    $lastYear = (int) $matches[1];
                    $lastYearURI = $link->href;
                }
            }
        }

        if ($lastYearURI) {
            $this->collectDataInList(getSimpleHTMLDOM($lastYearURI), $customizeItemCall);
        }
    }

    public function collectData(): void
    {
        # Collect items
        $this->collectDataFromCurrentAndLastYear(self::BAYERN2_ROOT_URI, [$this, 'collectDataForBayern2']);
        $this->collectDataFromCurrentAndLastYear(self::SWR1_ROOT_URI, [$this, 'collectDataForSWR1']);

        # Sort items by decreasing timestamp
        usort($this->items, fn (array $a, array $b): int => strtotime($b['timestamp']) <=> strtotime($a['timestamp']));
    }
}
