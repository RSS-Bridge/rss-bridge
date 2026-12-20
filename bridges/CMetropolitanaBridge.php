<?php

declare(strict_types=1);

class CMetropolitanaBridge extends BridgeAbstract
{
    const NAME = 'CMetropolitana';

    const URI = 'https://carrismetropolitana.pt';

    const DESCRIPTION = 'CMetropolitana | Alertas';

    const MAINTAINER = 'FJSFerreira';

    public function collectData(): void
    {
        $json = getContents('https://go.tmlmobilidade.pt/hub/api/v1/LA3SO/alerts');

        $data = Json::decode($json);

        foreach ($data['data'] as $entry) {
            $item = [];

            $item['uri'] = self::URI . '/alerts/' . $entry['_id'];
            $item['title'] = $entry['title'];
            $item['timestamp'] = (int) ($entry['active_period_start_date'] / 1000);
            $item['content'] = $entry['description'];

            $this->items[] = $item;
        }
    }
}
