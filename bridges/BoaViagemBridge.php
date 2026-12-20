<?php

declare(strict_types=1);

class BoaViagemBridge extends BarraqueiroBridgeAbstract
{
    const NAME = 'Boa Viagem';

    const URI = 'https://boa-viagem.pt/';

    const DESCRIPTION = 'Boa Viagem - Informação ao Público';

    public function collectData(): void
    {
        parent::collectDataBarraqueiro(self::URI, self::URI . '/boaviagem/Boa-Viagem');
    }
}
