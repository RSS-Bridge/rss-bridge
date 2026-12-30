<?php

class WalkscapeBridge extends BridgeAbstract
{
    const MAINTAINER = 'dirkschut';
    const NAME = 'WalkScape DevBlog';
    const URI = 'https://portal.walkscape.app/development';
    const DESCRIPTION = 'All WalkScape devblog/devupdate posts from the portal API (the portal has no RSS feed; the Substack feed lags behind and stops at DevBlog #97).';

    const PARAMETERS = [
        [
            'limit' => self::LIMIT,
        ],
    ];

    public function getURI(): string
    {
        return self::URI;
    }

    public function collectData(): void
    {
        if (!class_exists('Parsedown')) {
            require_once __DIR__ . '/../lib/parsedown/Parsedown.php';
        }
        $parsedown = new Parsedown();

        $limit = (int)($this->getInput('limit') ?? 200);
        if ($limit <= 0) {
            $limit = PHP_INT_MAX;
        }

        // The portal's own public API (used by its web client):
        // GET /portal/shared/post?category=development&page=N&per_page=200
        //     &sort=descending&sort_by=created_at
        // Returns a JSON array of post objects (id, title, description,
        // text as markdown, created_at, users.username, ...).
        $perPage = 200;
        $page = 1;
        $seen = [];
        do {
            $query = 'category=development&page=' . $page . '&per_page=' . $perPage . '&sort=descending&sort_by=created_at';
            $url = 'https://api.web.walkscape.app/portal/shared/post?' . $query;
            $json = getContents($url);
            if (!is_string($json) || $json === '') {
                break;
            }
            $posts = json_decode($json, true);
            if (!is_array($posts) || $posts === []) {
                break;
            }
            foreach ($posts as $post) {
                if (count($this->items) >= $limit) {
                    break 2;
                }
                $id = (int)($post['id'] ?? 0);
                $title = (string)($post['title'] ?? '');
                if ($id <= 0 || isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;

                $body = (string)($post['text'] ?? '');
                $description = (string)($post['description'] ?? '');
                $content = $body !== '' ? $parsedown->text($body) : '<p>' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '</p>';

                $this->items[] = [
                    'title' => $title,
                    'uri' => 'https://portal.walkscape.app/post/' . $id,
                    'timestamp' => isset($post['created_at']) ? (strtotime($post['created_at']) ?: null) : null,
                    'content' => $content,
                    'author' => $post['users']['username'] ?? null,
                ];
            }
            $page++;
        } while (count($posts) >= $perPage && $page <= 20);
    }
}
