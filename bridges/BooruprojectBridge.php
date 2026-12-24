<?php

class BooruprojectBridge extends DanbooruBridge
{
    const MAINTAINER = 'mitsukarenai';

    const NAME = 'Booruproject';

    const URI = 'https://booru.org/';

    const DESCRIPTION = 'Returns images from given page of booruproject';

    const PARAMETERS = [
        'global' => [
            'p' => [
                'name' => 'page',
                'defaultValue' => 0,
                'type' => 'number',
            ],
            't' => [
                'name' => 'tags',
                'required' => true,
                'exampleValue'  => 'tagme',
                'title' => 'Use "all" to get all posts',
            ],
        ],
        'Booru subdomain (subdomain.booru.org)' => [
            'i' => [
                'name' => 'Subdomain',
                'required' => true,
                'exampleValue'  => 'rm',
            ],
        ],
    ];

    const PATHTODATA = '.thumb';

    const IDATTRIBUTE = 'id';

    const TAGATTRIBUTE = 'title';

    const PIDBYPAGE = 20;

    protected function getFullURI(): string
    {
        return $this->getURI()
        . 'index.php?page=post&s=list&pid='
        . ($this->getInput('p') ? ($this->getInput('p') - 1) * static::PIDBYPAGE : '')
        . '&tags=' . urlencode($this->getInput('t'));
    }

    protected function getTags(simple_html_dom_node $element): string
    {
        $tags = parent::getTags($element);
        $tags = explode(' ', $tags);

        // Remove statistics from the tags list (identified by colon)
        foreach ($tags as $key => $tag) {
            if (str_contains($tag, ':')) {
                unset($tags[$key]);
            }
        }

        return implode(' ', $tags);
    }

    public function getURI(): string
    {
        if ($this->getInput('i') !== null) {
            return 'https://' . $this->getInput('i') . '.booru.org/';
        }

        return parent::getURI();
    }

    public function getName(): string
    {
        if ($this->getInput('i') !== null) {
            return static::NAME . ' ' . $this->getInput('i');
        }

        return parent::getName();
    }
}
