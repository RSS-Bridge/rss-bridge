<?php

class TbibBridge extends GelbooruBridge
{
    const MAINTAINER = 'mitsukarenai';

    const NAME = 'Tbib';

    const URI = 'https://tbib.org/';

    const DESCRIPTION = 'Returns images from given page';

    protected function buildThumbnailURI(object $element): string
    {
        $regex = '/\.\w+$/';
        return $this->getURI() . 'thumbnails/' . $element->directory
        . '/thumbnail_' . preg_replace($regex, '.jpg', $element->image);
    }
}
