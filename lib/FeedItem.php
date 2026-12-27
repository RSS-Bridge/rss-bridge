<?php

class FeedItem
{
    protected ?string $uri = null;

    protected ?string $title = null;

    protected ?int $timestamp = null;

    protected ?string $author = null;

    protected ?string $content = null;

    protected array $enclosures = [];

    protected array $categories = [];

    protected ?string $uid = null;

    protected array $misc = [];

    public static function fromArray(array $itemArray): self
    {
        $item = new self();
        foreach ($itemArray as $key => $value) {
            $item->__set($key, $value);
        }
        return $item;
    }

    private function __construct()
    {
    }

    public function __set(string $name, mixed $value): void
    {
        match ($name) {
            'uri' => $this->setURI($value),
            'title' => $this->setTitle($value),
            'timestamp' => $this->setTimestamp($value),
            'author' => $this->setAuthor($value),
            'content' => $this->setContent($value),
            'enclosures' => $this->setEnclosures($value),
            'categories' => $this->setCategories($value),
            'uid' => $this->setUid($value),
            default => $this->addMisc($name, $value),
        };
    }

    public function __get(string $name): mixed
    {
        switch ($name) {
            case 'uri':
                return $this->getURI();
            case 'title':
                return $this->getTitle();
            case 'timestamp':
                return $this->getTimestamp();
            case 'author':
                return $this->getAuthor();
            case 'content':
                return $this->getContent();
            case 'enclosures':
                return $this->getEnclosures();
            case 'categories':
                return $this->getCategories();
            case 'uid':
                return $this->getUid();
            default:
                if (array_key_exists($name, $this->misc)) {
                    return $this->misc[$name];
                }
                return null;
        }
    }

    public function getURI(): ?string
    {
        return $this->uri;
    }

    public function setURI(mixed $uri): void
    {
        $this->uri = null;

        if ($uri instanceof simple_html_dom_node) {
            if ($uri->hasAttribute('href')) { // Anchor
                $uri = $uri->href;
            } elseif ($uri->hasAttribute('src')) { // Image
                $uri = $uri->src;
            }
        }
        if (! is_string($uri)) {
            return;
        }
        $uri = trim($uri);
        // Intentionally doing a weak url validation here because FILTER_VALIDATE_URL is too strict
        if (! preg_match('#^https?://#i', $uri)) {
            return;
        }
        $this->uri = $uri;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(mixed $title): void
    {
        $this->title = null;
        if (is_string($title)) {
            $this->title = truncate(trim($title));
        }
    }

    public function getTimestamp(): ?int
    {
        return $this->timestamp;
    }

    public function setTimestamp(mixed $datetime): void
    {
        $this->timestamp = null;
        if (is_numeric($datetime)) {
            $timestamp = $datetime;
        } else {
            $timestamp = strtotime($datetime);
        }
        if ($timestamp > 0) {
            $this->timestamp = $timestamp;
        }
    }

    public function getAuthor(): ?string
    {
        return $this->author;
    }

    public function setAuthor(mixed $author): void
    {
        $this->author = null;
        if (is_string($author)) {
            $this->author = $author;
        }
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    /**
     * @param string|array|\simple_html_dom|\simple_html_dom_node $content The item content
     */
    public function setContent(mixed $content): void
    {
        $this->content = null;

        if (
            $content instanceof simple_html_dom
            || $content instanceof simple_html_dom_node
        ) {
            $content = (string) $content;
        }

        if (is_string($content)) {
            $this->content = $content;
        }
    }

    public function getEnclosures(): array
    {
        return $this->enclosures;
    }

    public function setEnclosures(mixed $enclosures): void
    {
        $this->enclosures = [];

        if (! is_array($enclosures)) {
            return;
        }
        foreach ($enclosures as $enclosure) {
            if (
                filter_var(
                    $enclosure,
                    FILTER_VALIDATE_URL,
                    FILTER_FLAG_PATH_REQUIRED
                ) && ! in_array($enclosure, $this->enclosures)
            ) {
                $this->enclosures[] = $enclosure;
            }
        }
    }

    public function getCategories(): array
    {
        return $this->categories;
    }

    public function setCategories(mixed $categories): void
    {
        $this->categories = [];

        if (! is_array($categories)) {
            return;
        }
        foreach ($categories as $category) {
            if (is_string($category)) {
                $this->categories[] = $category;
            }
        }
    }

    public function getUid(): ?string
    {
        return $this->uid;
    }

    public function setUid(mixed $uid): void
    {
        $this->uid = null;
        if (is_int($uid)) {
            $uid = (string) $uid;
        }
        if (! is_string($uid)) {
            return;
        }
        if (preg_match('/^[a-f0-9]{40}$/', $uid)) {
            // Preserve sha1 hash
            $this->uid = $uid;
        } else {
            $this->uid = sha1($uid);
        }
    }

    public function addMisc(string $name, mixed $value): void
    {
        $this->misc[$name] = $value;
    }

    public function toArray(): array
    {
        return array_merge(
            [
                'uri' => $this->uri,
                'title' => $this->title,
                'timestamp' => $this->timestamp,
                'author' => $this->author,
                'content' => $this->content,
                'enclosures' => $this->enclosures,
                'categories' => $this->categories,
                'uid' => $this->uid,
            ],
            $this->misc
        );
    }
}
