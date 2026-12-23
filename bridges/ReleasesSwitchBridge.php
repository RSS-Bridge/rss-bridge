<?php

declare(strict_types=1);

// This bridge depends on Releases3DSBridge
if (! class_exists('Releases3DSBridge')) {
    include(__DIR__ . '/Releases3DSBridge.php');
}

class ReleasesSwitchBridge extends Releases3DSBridge
{
    const NAME = 'Switch Scene Releases';

    const URI = 'https://nswdb.com/';

    const DESCRIPTION = 'Returns the newest scene releases for Nintendo Switch.';

    public function collectData(): void
    {
        $this->collectDataUrl(self::URI . 'xml.php');
    }
}
