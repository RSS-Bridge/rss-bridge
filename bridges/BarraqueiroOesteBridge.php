<?php

declare(strict_types=1);

class BarraqueiroOesteBridge extends BarraqueiroBridgeAbstract
{
    const NAME = 'Barraqueiro Oeste';

    const URI = 'https://barraqueiro-oeste.pt/';

    const DESCRIPTION = 'Barraqueiro Oeste - Informação ao Público';

    public function collectData(): void
    {
        parent::collectDataBarraqueiro(self::URI, self::URI . '/barraqueirooeste/Barraqueiro-Oeste');
    }
}
