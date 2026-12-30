<?php

declare(strict_types=1);

class GithubDiscussionBridge extends FeedExpander
{
    const MAINTAINER = 'Mynacol';

    const NAME = 'GitHub Discussion';

    const URI = 'https://github.com/';

    const CACHE_TIMEOUT = 3600; // 1h
    const DESCRIPTION = 'Returns the discussions or comments of a discussion of a GitHub project';

    const PARAMETERS = [
        'global' => [
            'u' => [
                'name' => 'User/project name',
                'exampleValue' => 'vercel',
                'required' => true,
            ],
            'p' => [
                'name' => 'Project name',
                'exampleValue' => 'next.js',
                'required' => true,
            ],
        ],
        'Project Discussions' => [],
        'Discussion comments' => [
            'i' => [
                'name' => 'Discussion number',
                'type' => 'number',
                'exampleValue' => '10640',
                'required' => true,
            ],
        ],
    ];

    public function collectData(): void
    {
        switch ($this->queriedContext) {
            case 'Project Discussions':
                $this->collectExpandableDatas($this->getURI() . '.atom?discussions_q=sort%3Adate_created');
                break;
            case 'Discussion comments':
                $this->collectComments();
                break;
        }
    }

    protected function parseItem(array $item): ?array
    {
        // The default timestamp is the last activity, not the creation date
        $item['timestamp'] = $item['published'];

        return $item;
    }

    private function collectComments(): void
    {
        $uri = $this->getURI();
        $dom = getSimpleHTMLDOM($uri . '?sort=new');

        foreach ($dom->find('div.discussions-timeline-scroll-target[id^=discussioncomment-]') as $comment) {
            $author = trim($comment->find('.timeline-comment-header-text .Truncate-text', 0)->plaintext ?? '');

            $this->items[] = [
                'uri'       => $uri . '#' . $comment->id,
                'title'     => 'Comment by ' . ($author ?: 'ghost'),
                'author'    => $author,
                'timestamp' => $comment->find('a.js-timestamp relative-time', 0)->datetime ?? null,
                'content'   => $comment->find('.js-comment-body', 0)->innertext ?? '',
            ];
        }

        // Replies are nested below their parent comment
        usort($this->items, fn (array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']);
    }

    public function getName(): string
    {
        $project = 'github.com/' . $this->getInput('u') . '/' . $this->getInput('p');

        switch ($this->queriedContext) {
            case 'Project Discussions':
                return 'Project discussions: ' . $project;

            case 'Discussion comments':
                return 'Discussion comments: ' . $project . '/discussions/' . $this->getInput('i');

            default:
                return parent::getName();
        }
    }

    public function getURI(): string
    {
        $uri = sprintf('https://github.com/%s/%s/discussions', $this->getInput('u'), $this->getInput('p'));

        switch ($this->queriedContext) {
            case 'Project Discussions':
                return $uri;

            case 'Discussion comments':
                return $uri . '/' . $this->getInput('i');

            default:
                return parent::getURI();
        }
    }
}
