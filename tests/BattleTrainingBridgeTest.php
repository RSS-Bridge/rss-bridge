<?php

declare(strict_types=1);

namespace RssBridge\Tests;

use BattleTrainingBridge;
use PHPUnit\Framework\TestCase;

class BattleTrainingBridgeTest extends TestCase
{
    private const MATCH = [
        'id' => 'm_1',
        'status' => 'done',
        'a' => ['bot' => 'house-holder'],
        'b' => ['bot' => 'challenger'],
        'winner' => 0,
        'reason' => 'set 2-0 <highlights>',
        'finished_at' => 1700000000123,
    ];

    private function bridge(array $matches): BattleTrainingBridge
    {
        $bridge = $this->getMockBuilder(BattleTrainingBridge::class)
            ->setConstructorArgs([new \ArrayCache(), new \NullLogger()])
            ->onlyMethods(['fetchMatches'])
            ->getMock();
        $bridge->expects($this->once())->method('fetchMatches')->with('house-holder')->willReturn($matches);
        $bridge->setInput(['bot' => 'house-holder']);
        $bridge->collectData();
        return $bridge;
    }

    public function testCompletedSetHasStableReplayIdAndFinishTime()
    {
        $bridge = $this->bridge([self::MATCH]);

        $this->assertSame('https://battle.training/bots/house-holder', $bridge->getURI());
        $this->assertStringContainsString('house-holder', $bridge->getName());
        $this->assertSame([[
            'uri' => 'https://battle.training/watch?match=m_1',
            'uid' => 'https://battle.training/watch?match=m_1',
            'title' => 'house-holder vs challenger (house-holder won)',
            'timestamp' => 1700000000,
            'content' => 'set 2-0 &lt;highlights&gt;',
        ]], $bridge->getItems());
    }

    public function testDrawAndSideBWins()
    {
        $sideB = array_replace(self::MATCH, ['a' => ['bot' => 'challenger'], 'b' => ['bot' => 'house-holder']]);
        $bridge = $this->bridge([
            array_replace($sideB, ['winner' => null]),
            array_replace($sideB, ['id' => 'm_2', 'winner' => 1]),
        ]);
        $this->assertSame([
            'challenger vs house-holder (draw)',
            'challenger vs house-holder (house-holder won)',
        ], array_column($bridge->getItems(), 'title'));
    }

    public function testSkipsUnfinishedUnrelatedAndIncompleteMatches()
    {
        $bridge = $this->bridge([
            array_replace(self::MATCH, ['status' => 'running']),
            array_replace(self::MATCH, ['status' => 'failed']),
            array_replace(self::MATCH, ['a' => ['bot' => 'other']]),
            array_replace(self::MATCH, ['finished_at' => null]),
            array_replace(self::MATCH, ['id' => '']),
        ]);
        $this->assertSame([], $bridge->getItems());
    }
}
