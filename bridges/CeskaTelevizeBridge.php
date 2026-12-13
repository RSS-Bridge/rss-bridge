<?php

class CeskaTelevizeBridge extends BridgeAbstract
{
    const NAME = 'Česká televize';
    const URI = 'https://www.ceskatelevize.cz';
    const CACHE_TIMEOUT = 3600;
    const DESCRIPTION = 'Return newest videos';
    const MAINTAINER = 'kolarcz';

    const PARAMETERS = [
        [
            'url' => [
                'name' => 'url to the show',
                'required' => true,
                'exampleValue' => 'https://www.ceskatelevize.cz/porady/1097181328-udalosti/'
            ]
        ]
    ];

    public function collectData(): void
    {
        $url = $this->getInput('url');

        $validUrl = '/^(https:\/\/www\.ceskatelevize\.cz\/porady\/\d+-[a-z0-9-]+\/)(bonus\/)?$/';
        if (!preg_match($validUrl, $url, $match)) {
            throwServerException('Invalid url');
        }

        $category = rtrim($match[2] ?? '', '/') ?: 'nove';
        $fixedUrl = "{$match[1]}dily/{$category}/";

        $html = getSimpleHTMLDOM($fixedUrl);

        $this->feedUri = $fixedUrl;
        $this->feedName = $this->getFeedName($html);
        if ($category !== 'nove') {
            $this->feedName .= " ({$category})";
        }

        foreach ($html->find('#episodeListSection a[data-testid=card]') as $element) {
            // The accessibility variant shares title and date with the regular episode
            if (str_contains($element->plaintext, 'Znakový jazyk')) {
                continue;
            }

            $cleanDate = $this->getBroadcastDate($element);
            $imageUrl = $this->getImageUrl($element);
            $description = $this->getEpisodeDescription($element);

            $content = $description ?? '';
            if ($imageUrl !== null) {
                $content = '<img src="' . $imageUrl . '" /><br />' . $content;
            }

            $item = [
                'title'     => $this->fixChars($element->find('h3', 0)->plaintext),
                'uri'       => self::URI . $element->getAttribute('href'),
                'content'   => $content,
                'timestamp' => $cleanDate === null ? null : $this->getUploadTimeFromString($cleanDate),
            ];

            $this->items[] = $item;
        }
    }

    private function getFeedName(\simple_html_dom $html): string
    {
        $heading = $html->find('h1', 0);
        if ($heading !== null) {
            return $this->fixChars($heading->plaintext);
        }

        $title = $html->find('title', 0);
        if ($title === null) {
            return parent::getName();
        }

        return $this->fixChars(str_replace('Přehled dílů — ', '', $title->plaintext));
    }

    private function getEpisodeDescription($element): ?string
    {
        $paragraph = $element->find('p[class^=content-]', 0) ?? $element->find('p', -1);

        return $paragraph === null ? null : $this->fixChars($paragraph->plaintext);
    }

    private function getBroadcastDate($element): ?string
    {
        $span = $element->find('div[class^=playTime-] span', 0);
        $span ??= $element->find('[data-testid=episode-item-broadcast] span', 0);

        return $span === null ? null : preg_replace('/[^0-9.]/', '', $span->plaintext);
    }

    private function getImageUrl($element): ?string
    {
        $image = $element->find('img', 0);
        if ($image === null) {
            return null;
        }

        $srcset = $image->getAttribute('srcset') ?: $image->getAttribute('src');
        $urls = preg_split('/[\s,]+/', (string) $srcset, -1, PREG_SPLIT_NO_EMPTY);

        return $urls[0] ?? null;
    }

    private function getUploadTimeFromString(string $string)
    {
        if (strpos($string, 'dnes') !== false) {
            return strtotime('today');
        }
        if (strpos($string, 'včera') !== false) {
            return strtotime('yesterday');
        }
        if (!preg_match('/(\d+).(\d+).((\d+))?/', $string, $match)) {
            throwServerException('Could not get date from Česká televize string');
        }

        $date = sprintf('%04d-%02d-%02d', $match[3] ?? date('Y'), $match[2], $match[1]);
        return strtotime($date);
    }

    private function fixChars($text): string
    {
        return html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    }

    public function getURI()
    {
        return $this->feedUri ?? parent::getURI();
    }

    public function getName()
    {
        return $this->feedName ?? parent::getName();
    }
}
