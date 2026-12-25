<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class WikipediaBridgeTest extends TestCase
{
    public function testTitleFromHtmlDecodesEntities(): void
    {
        $html = '... that <a href="/wiki/Honey_Revenge">Honey Revenge</a>&#39;s &amp; &quot;fans&quot; won?';

        $this->assertSame('... that Honey Revenge\'s & "fans" won?', WikipediaBridge::titleFromHtml($html));
    }

    public function testTitleFromHtmlKeepsPlainText(): void
    {
        $this->assertSame('... that bold text', WikipediaBridge::titleFromHtml('... that <b>bold</b> text'));
    }
}
