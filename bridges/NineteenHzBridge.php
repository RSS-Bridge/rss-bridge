<?php

declare(strict_types=1);

class NineteenHzBridge extends BridgeAbstract
{
    const NAME = '19Hz';

    const URI = 'https://19hz.info/';

    const DESCRIPTION = 'Electronic music events by region and location.';

    const MAINTAINER = 'ItzEdInYourBed';

    const PARAMETERS = [[
        'listing' => [
            'name' => 'Region and location',
            'type' => 'list',
            'defaultValue' => 'LosAngeles',
            'values' => [
                'Los Angeles / Southern California' => [
                    'All locations' => 'LosAngeles',
                    'Los Angeles' => 'LosAngeles/Los Angeles',
                    'San Diego' => 'LosAngeles/San Diego',
                    'Inland Empire' => 'LosAngeles/inland bernardino riverside',
                ],
                'San Francisco Bay Area / Northern California' => [
                    'All locations' => 'BayArea',
                    'San Francisco' => 'BayArea/San Francisco',
                    'Oakland' => 'BayArea/Oakland',
                    'San Jose' => 'BayArea/San Jose',
                    'Sacramento' => 'BayArea/Sacramento',
                ],
                'Seattle' => [
                    'All locations' => 'Seattle',
                ],
                'Atlanta' => [
                    'All locations' => 'Atlanta',
                    'Atlanta' => 'Atlanta/Atlanta',
                    'Birmingham' => 'Atlanta/Birmingham',
                    'Chattanooga' => 'Atlanta/Chattanooga',
                    'Greenville' => 'Atlanta/Greenville',
                ],
                'Miami' => [
                    'All locations' => 'Miami',
                    'Miami' => 'Miami/Miami',
                    'Miami Beach' => 'Miami/Miami Beach',
                    'Fort Lauderdale' => 'Miami/Lauderdale',
                ],
                'Washington, DC / Maryland / Virginia' => [
                    'All locations' => 'DC',
                    'Washington, DC' => 'DC/Washington',
                    'Baltimore' => 'DC/Baltimore',
                    'Virginia' => 'DC/, VA',
                ],
                'Toronto' => [
                    'All locations' => 'Toronto',
                    'Toronto' => 'Toronto/Toronto',
                ],
                'Iowa / Nebraska' => [
                    'All locations' => 'Iowa',
                    'Iowa' => 'Iowa/, IA)',
                    'Nebraska' => 'Iowa/, NE)',
                ],
                'Texas' => [
                    'All locations' => 'Texas',
                    'Austin' => 'Texas/Austin',
                    'Dallas' => 'Texas/Dallas Worth Arlington',
                    'Houston' => 'Texas/Houston',
                    'San Antonio' => 'Texas/San Antonio',
                    'El Paso' => 'Texas/El Paso',
                ],
                'Denver' => [
                    'All locations' => 'Denver',
                    'Denver' => 'Denver/Denver',
                ],
                'Chicago' => [
                    'All locations' => 'CHI',
                ],
                'Detroit' => [
                    'All locations' => 'Detroit',
                ],
                'Massachusetts' => [
                    'All locations' => 'Massachusetts',
                    'Boston' => 'Massachusetts/Boston',
                    'Cambridge' => 'Massachusetts/Cambridge',
                ],
                'Phoenix' => [
                    'All locations' => 'Phoenix',
                    'Phoenix' => 'Phoenix/Phoenix',
                    'Tucson' => 'Phoenix/Tucson',
                ],
                'Portland / Oregon' => [
                    'All locations' => 'ORE',
                    'Portland' => 'ORE/Portland',
                ],
                'Vancouver' => [
                    'All locations' => 'BC',
                    'Vancouver' => 'BC/Vancouver',
                ],
            ],
        ],
    ]];

    public function getURI(): string
    {
        $listing = $this->getInput('listing') ?: 'LosAngeles';
        return self::URI . 'eventlisting_' . explode('/', $listing)[0] . '.php';
    }

    public function getName(): string
    {
        $listing = $this->getInput('listing');
        foreach (self::PARAMETERS[0]['listing']['values'] as $region => $locations) {
            $location = array_search($listing, $locations, true);
            if ($location !== false) {
                return '19Hz - ' . $region . ($location === 'All locations' ? '' : ' - ' . $location);
            }
        }
        return self::NAME;
    }

    public function collectData(): void
    {
        $uri = $this->getURI();
        $html = $this->loadCacheValue($uri);
        if ($html === null) {
            $html = getContents($uri);
            $this->saveCacheValue($uri, $html, 900);
        }
        $document = new DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">' . mb_scrub($html, 'UTF-8'), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $tables = $xpath->query('//table[.//th[normalize-space(.)="Event Title @ Venue"]]');
        if (! $tables->length) {
            throw new Exception('Could not find the 19Hz event listings');
        }
        $filter = explode('/', $this->getInput('listing') ?? '', 2)[1] ?? '';
        $seen = [];
        foreach ($tables as $table) {
            foreach ($xpath->query('.//tr[td]', $table) as $row) {
                $cells = $xpath->query('./td', $row);
                if ($cells->length < 6) {
                    continue;
                }
                $fields = [];
                foreach ($cells as $cell) {
                    foreach ($xpath->query('.//br', $cell) as $br) {
                        $br->parentNode->replaceChild($document->createTextNode(' '), $br);
                    }
                    $fields[] = trim(preg_replace('/\s+/u', ' ', $cell->textContent));
                }
                [$when, $title, $tags, $admission, $organizers] = $fields;
                if ($title === '' || ! $this->matchesLocation($fields, $filter)) {
                    continue;
                }
                $links = [];
                /** @var \DOMElement $anchor */
                foreach ($xpath->query('.//a[@href]', $row) as $anchor) {
                    $url = urljoin($uri, trim($anchor->getAttribute('href')));
                    if (preg_match('~^https?://~i', $url)) {
                        $links[$url] = trim($anchor->textContent);
                    }
                }
                $content = '<p><strong>' . htmlspecialchars($title) . '</strong></p><p>' . htmlspecialchars($when) . '</p>';
                foreach (
                    [
                        'Genres' => $tags,
                        'Price / age' => $admission,
                        'Organizers' => $organizers,
                    ] as $label => $value
                ) {
                    if ($value !== '') {
                        $content .= '<p>' . $label . ': ' . htmlspecialchars($value) . '</p>';
                    }
                }
                foreach ($links as $url => $label) {
                    $content .= '<p><a href="' . htmlspecialchars($url, ENT_QUOTES) . '">' . htmlspecialchars($label ?: $url) . '</a></p>';
                }
                $day = ($fields[6] ?? '') ?: $when;
                $id = sha1($uri . '|' . $day . '|' . $title);
                if (isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                $this->items[] = [
                    'uid' => $id,
                    'title' => $title,
                    'uri' => array_key_first($links) ?: $uri,
                    'content' => $content,
                    'categories' => array_values(array_filter(array_map(trim(...), explode(',', $tags)))),
                ];
            }
        }
    }

    /**
     * @param string[] $fields
     */
    private function matchesLocation(array $fields, string $filter): bool
    {
        if ($filter === '') {
            return true;
        }
        $alternatives = ['inland bernardino riverside', 'Tampa Petersburg', 'Dallas Worth Arlington'];
        $terms = in_array($filter, $alternatives, true) ? explode(' ', $filter) : [$filter];
        foreach ($terms as $term) {
            foreach ($fields as $field) {
                if (stripos($field, ltrim($term, '-')) !== false) {
                    return $term[0] !== '-';
                }
            }
        }
        return $filter[0] === '-';
    }
}
