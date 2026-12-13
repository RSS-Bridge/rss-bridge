<?php

/**
 *
 * this code downloads the HTML page with product news from ARGOS website (https://www.i4wifi.cz), parses it, extracts key information
 *  about each article (title, link, date, description, images), and formats it into a structured form,
 *  likely for further processing, such as creating an RSS feed.
 */

class ElektroARGOSBridge extends BridgeAbstract
{
    const NAME = 'Elektro ARGOS';
    const URI = 'https://www.argos.cz/';
    const DESCRIPTION = 'News, events and promotions on ARGOS electro shop - www.argos.cz - Czech Republic';
    const MAINTAINER = 'pprenghyorg';
    const CACHE_TIMEOUT = 86400;

    // Only Weekly offer and Promotional letter are supported
    const PARAMETERS = [
        'News and articles' => [],
        'Events' => [],
        'Topics and Promos' => []
    ];

    /**
     * Fetches and processes data based on the selected context.
     *
     * This function retrieves the HTML content for the specified context's URI,
     * resolves relative links within the content, and then delegates the data
     * extraction to the appropriate method (currently only `collectNews` for the 'Articles' context).
     */
    public function collectData(): void
    {
        $html = getSimpleHTMLDOMCached($this->getURI(), self::CACHE_TIMEOUT);

        defaultLinkTo($html, static::URI);

        // Router
        switch ($this->queriedContext) {
            case 'News and articles':
                $this->collectNews($html);
                break;
            case 'Events':
                $this->collectEvents($html);
                break;
            case 'Topics and Promos':
                $this->collectTopic($html);
                break;
        }
    }

    /**
     * Returns the icon for the bridge.
     *
     * @return string The icon URL.
     */
    public function getURI()
    {
        $uri = static::URI;

        // URI Router
        switch ($this->queriedContext) {
            case 'News and articles':
                $uri .= 'akce/nabidka/';
                break;
            case 'Events':
                $uri .= 'pobocka-praha-hostivar/akce/udalosti/';
                break;
            case 'Topics and Promos':
                $uri .= 'pobocka-praha-hostivar/akce/temata/';
                break;
        }

        return $uri;
    }

    /**
     * Returns the keyword URL map for the bridge.
     *
     * @return string The Name.
     */
    public function getKeywordUrlMap()
    {
        // Get the keyword URL map from the class constant
        $keywordUrlMap = static::KEYWORDURLMAP;

        // returns the keyword URL map
        return $keywordUrlMap;
    }

    /**
     * Returns the name for the bridge.
     *
     * @return string The Name.
     */
    public function getName(): string
    {
        $name = static::NAME;

        $name .= ($this->queriedContext) ? ' - ' . $this->queriedContext : '';

        switch ($this->queriedContext) {
            case 'News and articles':
            case 'Events':
            case 'Topics and Promos':
                break;
        }

        return $name;
    }

    /**
     * Parse most used date formats
     *
     * Basically strtotime doesn't convert dates correctly due to formats
     * being hard to interpret. So we use the DateTime object, manually
     * fixing dates and times (set to 00:00:00.000).
     *
     * We don't know the timezone, so just assume +00:00 (or whatever
     * DateTime chooses)
     */
    private function fixDate($date): string
    {
        $df = $this->parseDateTimeFromString($date);

        return date_format($df, 'U');
    }

    /**
     * Extracts the images from the article.
     *
     * @param object $article The article object.
     * @return array An array of image URLs.
     */
    private function extractImages($article): array
    {
        // Notice: We can have zero or more images (though it should mostly be 1)
        $elements = $article->find('img');

        $images = [];

        foreach ($elements as $img) {
            $images[] = $img->src;
        }

        return $images;
    }

    // region Weekly offer

    /**
     * Collects uri, timestamp, title, content and images in the product offers from the HTML and transforms to rss.
     *
     * @param object $html The HTML object.
     */
    private function collectNews(\simple_html_dom $html): void
    {
        // Check if page contains articles and split by class
        $articles = $html->find('.com-news-feature-prerex') or
            throwServerException('No articles found! Layout might have changed!');

        // Articles loop
        foreach ($articles as $article) {
            $item = [];

            // Add URI
            $item['uri'] = $this->extractNewsUri($article);
//            echo $item['uri'] . '<BR>';
            // Add title
            $item['title'] = $this->extractNewsTitle($article);
//            echo $item['title'] . '<BR>';
            $item['enclosures'] = $this->extractImages($article);

            // Add to rss query
            $this->items[] = $item;
        }
    }

    /**
     * Collects uri, timestamp, title, content and images in the promotional letter from the HTML and transforms to rss.
     *
     * @param object $html The HTML object.
     */
    private function collectEvents(\simple_html_dom $html): void
    {
        // Check if page contains articles and split by class
        $articles = $html->find('.com-news-common-prerex') or
            throwServerException('No articles found! Layout might have changed!');

        // Articles loop
        foreach ($articles as $article) {
            $item = [];

            // Add URI
            $item['uri'] = $this->extractEventUri($article);
            // Add title
            $item['title'] = $this->extractEventTitle($article);
            // Add content
            $item['content'] = $this->extractEventDescription($article);
            // Parse time
            $newsDate = $this->extractDate($article);
            // Remove prefix
            $newsDate = str_replace('zveřejněno: ', '', $newsDate);
            // Fix date
            $item['timestamp'] = $this->fixDate($newsDate);
            // Add images
            $item['enclosures'] = $this->extractImages($article);

            // Add to rss query
            $this->items[] = $item;
        }
    }

    /**
     * Collects uri, timestamp, title, content and images in the promotional letter from the HTML and transforms to rss.
     *
     * @param object $html The HTML object.
     */
    private function collectTopic(\simple_html_dom $html): void
    {
        // Check if page contains articles and split by class
        $articles = $html->find('.com-news-common-prerex') or
            throwServerException('No articles found! Layout might have changed!');

        // Articles loop
        foreach ($articles as $article) {
            $item = [];

            // Add URI
            $item['uri'] = $this->extractEventUri($article);
            // Add title
            $item['title'] = $this->extractEventTitle($article);
            // Add content
            $item['content'] = $this->extractEventDescription($article);
            // Parse time
            $newsDate = $this->extractDate($article);
            // Remove prefix
            $newsDate = str_replace('zveřejněno: ', '', $newsDate);
            // Fix date
            $item['timestamp'] = $this->fixDate($newsDate);
            // Add images
            $item['enclosures'] = $this->extractImages($article);

            // Add to rss query
            $this->items[] = $item;
        }
    }

    /**
     * Extracts the URI of the news article.
     *
     * @param object $article The article object.
     * @return string The URI of the news article.
     */
    private function extractEventUri($article)
    {
        return $article->href;
    }


    /**
     * Extracts the URI of the news article.
     *
     * @param object $article The article object.
     * @return string The URI of the news article.
     */
    private function extractNewsUri($article)
    {
        // Return URI of the article
        $element = $article->find('a', 0) or
            throwServerException('Anchor not found!');

        return $element->href;
    }

    /**
     * Extracts the date of the news article.
     *
     * @param object $article The article object.
     * @return string The date of the news article.
     */
    private function extractDate($article)
    {
        // Check if date is set
        $element = $article->find('div.com-news-common-prerex__date', 0) or
            throwServerException('Date not found!');

        return $element->plaintext;
    }

    /**
     * Extracts the description of the news article.
     *
     * @param object $article The article object.
     * @return string The description of the news article.
     */
    private function extractEventDescription($article)
    {
        // Extract description
        $element = $article->find('.com-news-common-prerex__text', 0);

        return $element->innertext;
    }

    /**
     * Extracts the title of the news article.
     *
     * @param object $article The article object.
     * @return string The title of the news article.
     */
    private function extractNewsTitle($article)
    {
        // Extract title
        $element = $article->find('img', 0) or
            throwServerException('Title not found!');

        return $element->alt;
    }

    /**
     * Extracts the title of the news article.
     *
     * @param object $article The article object.
     * @return string The title of the news article.
     */
    private function extractEventTitle($article)
    {
        // Extract title
        $element = $article->find('div.com-news-common-prerex__right-box', 0)->find('h3', 0)
            or throwServerException('Title not found!');

        return $element->plaintext;
    }

    /**
     * It attempts to recognize the date/time format in a string and create a DateTime object.
     *
     * It goes through the list of defined formats and tries to apply them to the input string.
     * Returns the first successfully parsed DateTime object that matches the entire string.
     *
     * @param string $dateString A string potentially containing a date and/or time.
     * @return DateTime|null A DateTime object if successfully recognized and parsed, otherwise null.
     */
    private function parseDateTimeFromString(string $dateString): ?DateTime
    {
        // List of common formats - YOU CAN AND SHOULD EXPAND IT according to expected inputs!
        // Order may matter if the formats are ambiguous.
        // It is recommended to give more specific formats (with time, full year) before more general ones.
        $possibleFormats = [
            // Czech formats (day.month.year)
            'd.m.Y H:i:s',  // 10.04.2025 10:57:47
            'j.n.Y H:i:s',  // 10.4.2025 10:57:47
            'd. m. Y H:i:s',  // 10. 04. 2025 10:57:47
            'j. n. Y H:i:s',  // 10. 4. 2025 10:57:47
            'd.m.Y H:i',  // 10.04.2025 10:57
            'j.n.Y H:i',  // 10.4.2025 10:57
            'd. m. Y H:i',  // 10. 04. 2025 10:57
            'j. n. Y H:i',  // 10. 4. 2025 10:57
            'd.m.Y',  // 10.04.2025
            'j.n.Y',  // 10.4.2025
            'd. m. Y',  // 10. 04. 2025
            'j. n. Y',  // 10. 4. 2025
            // ISO 8601 and international formats (year-month-day)
            'Y-m-d H:i:s',  // 2025-04-10 10:57:47
            'Y-m-d H:i',  // 2025-04-10 10:57
            'Y-m-d',  // 2025-04-10
            'YmdHis',  // 20250410105747
            'Ymd',  // 20250410
            // American formats (month/day/year) - beware of ambiguity!
            'm/d/Y H:i:s',  // 04/10/2025 10:57:47
            'n/j/Y H:i:s',  // 4/10/2025 10:57:47
            'm/d/Y H:i',  // 04/10/2025 10:57
            'n/j/Y H:i',  // 4/10/2025 10:57
            'm/d/Y',  // 04/10/2025
            'n/j/Y',  // 4/10/2025
            // Standard formats (including time zone)
            DateTime::ATOM,  // example. 2025-04-10T10:57:47+02:00
            DateTime::RFC3339,  // example. 2025-04-10T10:57:47+02:00
            DateTime::RFC3339_EXTENDED,  // example. 2025-04-10T10:57:47.123+02:00
            DateTime::RFC2822,  // example. Thu, 10 Apr 2025 10:57:47 +0200
            DateTime::ISO8601,  // example. 2025-04-10T105747+0200
            'Y-m-d\TH:i:sP',  // ISO 8601 s 'T' oddělovačem
            'Y-m-d\TH:i:s.uP',  // ISO 8601 s mikrosekundami
            // You can add more formats as needed...
            // e.g. 'd-M-Y' (10-Apr-2025) - requires English locale
            // e.g. 'j. F Y' (10. abren 2025) - requires Czech locale
        ];

        // Set locale for parsing month/day names (if using F, M, l, D)
        // E.g. setlocale(LC_TIME, 'cs_CZ.UTF-8'); or 'en_US.UTF-8');

        foreach ($possibleFormats as $format) {
            // We will try to create a DateTime object from the given format
            $dateTime = DateTime::createFromFormat($format, $dateString);

            // We check that the parsing was successful AND ALSO
            // that there were no errors or warnings during the parsing.
            // This is important to ensure that the format matches the ENTIRE string.
            if ($dateTime !== false) {
                $errors = DateTime::getLastErrors();
                if (!($errors)) {
                    // Success! We found a valid format for the entire string.
                    return $dateTime;
                }
            }
        }

        // If no format matches or parsing failed
        return null;
    }
}
