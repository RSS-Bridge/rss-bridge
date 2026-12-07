<?php

class BattleTrainingBridge extends BridgeAbstract
{
    const NAME = 'battle.training match results';
    const URI = 'https://battle.training/';
    const DESCRIPTION = 'Follow completed matches for one battle.training bot and watch the replays.';
    const CACHE_TIMEOUT = 900;
    const PARAMETERS = [[
        'bot' => [
            'name' => 'Bot name',
            'required' => true,
            'exampleValue' => 'house-holder',
        ],
    ]];

    public function getName()
    {
        $bot = $this->getInput('bot');
        return $bot !== null ? $bot . ' – ' . self::NAME : self::NAME;
    }

    public function getURI()
    {
        $bot = $this->getInput('bot');
        return $bot !== null ? self::URI . 'bots/' . rawurlencode($bot) : self::URI;
    }

    public function collectData()
    {
        $bot = $this->getInput('bot');
        foreach ($this->fetchMatches($bot) as $match) {
            if (($match['status'] ?? null) !== 'done') {
                continue;
            }
            $a = $match['a']['bot'] ?? null;
            $b = $match['b']['bot'] ?? null;
            if (!is_string($a) || !is_string($b) || ($bot !== $a && $bot !== $b)) {
                continue;
            }
            if (!is_string($match['id'] ?? null) || $match['id'] === '' || !is_int($match['finished_at'] ?? null)) {
                continue;
            }
            $title = $a . ' vs ' . $b;
            if (array_key_exists('winner', $match)) {
                if ($match['winner'] === null) {
                    $title .= ' (draw)';
                } elseif ($match['winner'] === 0 || $match['winner'] === 1) {
                    $title .= ' (' . ($match['winner'] === 0 ? $a : $b) . ' won)';
                }
            }
            $uri = self::URI . 'watch?match=' . rawurlencode($match['id']);
            $this->items[] = [
                'uri' => $uri,
                'uid' => $uri,
                'title' => $title,
                'timestamp' => intdiv($match['finished_at'], 1000),
                'content' => htmlspecialchars($match['reason'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            ];
        }
    }

    protected function fetchMatches(string $bot): array
    {
        $query = http_build_query(['bot' => $bot, 'limit' => 50]);
        $page = Json::decode(getContents('https://api.battle.training/api/matches?' . $query));
        if (!isset($page['matches']) || !is_array($page['matches'])) {
            throwServerException('Expected a list of battle.training matches');
        }
        return $page['matches'];
    }
}
