<?php

declare(strict_types=1);

namespace RssBridge\Tests;

use PHPUnit\Framework\TestCase;

final class SkimfeedBridgeTest extends TestCase
{
    public function testHotTopicsLinkToTheOriginalArticles(): void
    {
        \Configuration::loadConfiguration();
        $html = str_get_html(<<<'HTML'
            <div id="popbox"><ul>
                <li><a title="Article" href="r.php?q=2tech&l=1&h=Y%3DaHR0cHMlM0ElMkYlMkZleGFtcGxlLmNvbSUyRjIwMjYlMk">Article</a></li>
                <li><a title="Query" href="r.php?q=2tech&amp;l=2&amp;h=ZiaHR0cHM6Ly9leGFtcGxlLm9yZy94K3k%2FYT0lMk">Query</a></li>
                <li><a title="Legacy" href="r.php?q=2tech&l=3&u=http%3A%2F%2Fexample.net%2Fold%3Fx%3D1%26y%3Dtwo">Legacy</a></li>
            </ul></div>
            HTML);
        defaultLinkTo($html, \SkimfeedBridge::URI);

        $bridge = new \SkimfeedBridge(new \ArrayCache(), new \NullLogger());
        $method = new \ReflectionMethod($bridge, 'extractHotTopics');
        $method->invoke($bridge, $html);

        $this->assertSame([
            'https://example.com/2026/',
            'https://example.org/x+y?a=%2Fb',
            'http://example.net/old?x=1&y=two',
        ], array_column($bridge->getItems(), 'uri'));
    }
}
