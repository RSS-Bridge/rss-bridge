<?php

declare(strict_types=1);

namespace RssBridge\Tests;

use PHPUnit\Framework\TestCase;

final class FeedParserTest extends TestCase
{
    private \FeedParser $sut;

    protected function setUp(): void
    {
        $this->sut = new \FeedParser();
    }

    public function testRss1(): void
    {
        $xml = <<<XML
        <?xml version="1.0" encoding="utf-8"?> 
        <rdf:RDF 
          xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" 
          xmlns:cc="http://creativecommons.org/ns#"
          xmlns="http://purl.org/rss/1.0/"
        > 
        <channel rdf:about="http://meerkat.oreillynet.com/?_fl=rss1.0">
            <title>hello feed</title>
            <link>http://meerkat.oreillynet.com</link>
            <description>Meerkat: An Open Wire Service</description>
            
            <items>
                <rdf:Seq>
                    <rdf:li resource="http://c.moreover.com/click/here.pl?r123" />
                </rdf:Seq>
            </items>
        </channel>

        <item rdf:about="http://c.moreover.com/click/here.pl?r123">
            <title>XML: A Disruptive Technology</title> 
            <link>http://c.moreover.com/click/here.pl?r123</link>
            <description>desc</description>
        </item> 
        </rdf:RDF>
        XML;

        $feed = $this->sut->parseFeed($xml);

        $this->assertSame('hello feed', $feed['title']);
        $this->assertSame('http://meerkat.oreillynet.com', $feed['uri']);
        $this->assertNull($feed['icon']);

        $item = $feed['items'][0];
        $this->assertSame('XML: A Disruptive Technology', $item['title']);
        $this->assertSame('http://c.moreover.com/click/here.pl?r123', $item['uri']);
        $this->assertSame('desc', $item['content']);
        $this->assertSame([], $item['categories']);
    }

    public function testRss2(): void
    {
        $xml = <<<XML
        <?xml version="1.0"?>
        <rss version="2.0">
            <channel>
                <title>hello feed</title>
                <link>https://example.com/</link>
                <image>
                    <url>https://example.com/2.ico</url>
                </image>

                <item>
                    <title>hello world</title>
                    <link>https://example.com/1</link>
                    <description>desc2</description>
                    <pubDate>Tue, 26 Apr 2022 00:00:00 +0200</pubDate>
                    <author>root</author>
                    <category>cat1</category>
                    <category>cat2</category>
                    <enclosure url="https://example.com/1.png"></enclosure>
                </item>
            </channel>
        </rss>
        XML;

        $feed = $this->sut->parseFeed($xml);

        $this->assertSame('hello feed', $feed['title']);
        $this->assertSame('https://example.com/', $feed['uri']);
        $this->assertSame('https://example.com/2.ico', $feed['icon']);

        $item = $feed['items'][0];
        $this->assertSame('hello world', $item['title']);
        $this->assertSame('https://example.com/1', $item['uri']);
        $this->assertSame(1650924000, $item['timestamp']);
        $this->assertSame('root', $item['author']);
        $this->assertSame(['cat1', 'cat2'], $item['categories']);
        $this->assertSame('desc2', $item['content']);
        $this->assertSame(['https://example.com/1.png'], $item['enclosures']);
    }

    public function testAtom(): void
    {
        $xml = <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <feed xmlns="http://www.w3.org/2005/Atom" xmlns:media="http://search.yahoo.com/mrss/">
            <title>hello feed</title>
            <link href="https://example.com/1"></link>
            <icon>https://example.com/2.ico</icon>

            <entry>
                <title>hello world</title>
                <link href="https://example.com/1"></link>
                <author>
                    <name>root</name>
                </author>
                <content type="html">html</content>
                <updated>2015-11-05T14:38:49+01:00</updated>
            </entry>
        </feed>
        XML;

        $feed = $this->sut->parseFeed($xml);

        $this->assertSame('hello feed', $feed['title']);
        $this->assertSame('https://example.com/1', $feed['uri']);
        $this->assertSame('https://example.com/2.ico', $feed['icon']);

        $item = $feed['items'][0];
        $this->assertSame('hello world', $item['title']);
        $this->assertSame('https://example.com/1', $item['uri']);
        $this->assertSame(1446730729, $item['timestamp']);
        $this->assertSame('root', $item['author']);
        $this->assertSame([], $item['categories']);
        $this->assertSame('html', $item['content']);
    }

    public function testAppleItunesModule(): void
    {
        $xml = <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <rss
            version="2.0"
            xmlns:atom="http://www.w3.org/2005/Atom"
            xmlns:cc="http://web.resource.org/cc/"
            xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd"
            xmlns:media="http://search.yahoo.com/mrss/"
            xmlns:content="http://purl.org/rss/1.0/modules/content/"
            xmlns:podcast="https://podcastindex.org/namespace/1.0"
            xmlns:googleplay="http://www.google.com/schemas/play-podcasts/1.0"
            xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"
        >
            <channel>

                <item>
                    <itunes:duration>30:05</itunes:duration>
                    <enclosure length="48123248" type="audio/mpeg" url="https://example.com/1.mp3" />
                </item>
            </channel>
        </rss>
        XML;

        $feed = $this->sut->parseFeed($xml);

        $this->assertSame([], $feed['items'][0]['categories']);

        $expected = [
            'url'       => 'https://example.com/1.mp3',
            'length'    => '48123248',
            'type'      => 'audio/mpeg',
        ];
        $this->assertSame($expected, $feed['items'][0]['enclosure']);

        $this->assertSame(['https://example.com/1.mp3'], $feed['items'][0]['enclosures']);

        $this->assertSame([
            'duration' => '30:05',
        ], $feed['items'][0]['itunes']);
    }

    public function testYoutubeMediaModule(): void
    {
        $xml = <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/" xmlns="http://www.w3.org/2005/Atom">
         <link rel="self" href="http://www.youtube.com/feeds/videos.xml?channel_id=UCuCkxoKLYO_EQ2GeFtbM_bw"/>
         <id>yt:channel:uCkxoKLYO_EQ2GeFtbM_bw</id>
         <yt:channelId>uCkxoKLYO_EQ2GeFtbM_bw</yt:channelId>
         <title>Half as Interesting</title>
         <link rel="alternate" href="https://www.youtube.com/channel/UCuCkxoKLYO_EQ2GeFtbM_bw"/>
         <author>
          <name>Half as Interesting</name>
          <uri>https://www.youtube.com/channel/UCuCkxoKLYO_EQ2GeFtbM_bw</uri>
         </author>
         <published>2017-08-26T20:06:05+00:00</published>
         <entry>
          <id>yt:video:Upjg7F28DJw</id>
          <yt:videoId>Upjg7F28DJw</yt:videoId>
          <yt:channelId>UCuCkxoKLYO_EQ2GeFtbM_bw</yt:channelId>
          <title>The Nuke-Proof US Military Base in a Mountain</title>
          <link rel="alternate" href="https://www.youtube.com/watch?v=Upjg7F28DJw"/>
          <author>
           <name>Half as Interesting</name>
           <uri>https://www.youtube.com/channel/UCuCkxoKLYO_EQ2GeFtbM_bw</uri>
          </author>
          <published>2025-01-24T15:44:18+00:00</published>
          <updated>2025-01-25T06:55:19+00:00</updated>
          <media:group>
           <media:title>The Nuke-Proof US Military Base in a Mountain</media:title>
           <media:content url="https://www.youtube.com/v/Upjg7F28DJw?version=3" type="application/x-shockwave-flash" width="640" height="390"/>
           <media:thumbnail url="https://i2.ytimg.com/vi/Upjg7F28DJw/hqdefault.jpg" width="480" height="360"/>
           <media:description>Receive 10% off anything on bellroy.com: https://bit.ly/3HdOWu9</media:description>
           <media:community>
            <media:starRating count="10157" average="5.00" min="1" max="5"/>
            <media:statistics views="228462"/>
           </media:community>
          </media:group>
         </entry>
        </feed>
        XML;

        $feed = $this->sut->parseFeed($xml);

        $this->assertSame([], $feed['items'][0]['categories']);

        $expected = [
            'group' => [
                'title' => 'The Nuke-Proof US Military Base in a Mountain',
                'content' => '',
                'thumbnail' => '',
                'description' => 'Receive 10% off anything on bellroy.com: https://bit.ly/3HdOWu9',
                'community' => [
                    'starRating' => '',
                    'statistics' => '',
                ],
            ],
        ];
        $actual = $feed['items'][0]['media'];
        $this->assertSame($expected, $actual);
    }

    public function testAtomSummary(): void
    {
        $xml = <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <feed xmlns="http://www.w3.org/2005/Atom">
            <title>hello feed</title>
            <entry>
                <title>text summary</title>
                <summary>just a summary</summary>
            </entry>
            <entry>
                <title>html summary</title>
                <summary type="html">&lt;p&gt;hello&lt;/p&gt;</summary>
            </entry>
            <entry>
                <title>xhtml summary</title>
                <summary type="xhtml"><div xmlns="http://www.w3.org/1999/xhtml"><b>hello</b></div></summary>
            </entry>
            <entry>
                <title>summary and content</title>
                <summary>just a summary</summary>
                <content type="html">full text</content>
            </entry>
            <entry>
                <title>neither</title>
            </entry>
        </feed>
        XML;

        $items = $this->sut->parseFeed($xml)['items'];

        $this->assertSame('just a summary', $items[0]['content']);
        $this->assertSame('<p>hello</p>', $items[1]['content']);
        $this->assertSame('<div xmlns="http://www.w3.org/1999/xhtml"><b>hello</b></div>', $items[2]['content']);
        $this->assertSame('full text', $items[3]['content']);
        $this->assertSame('', $items[4]['content']);
    }
}
