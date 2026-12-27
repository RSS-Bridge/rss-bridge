<?php

class NintendoBridge extends XPathAbstract
{
    const NAME = 'Nintendo Software Updates';

    const URI = 'https://www.nintendo.com/en-gb/Support/Welcome-to-Nintendo-Support-11593.html';

    const DESCRIPTION = self::NAME;

    const MAINTAINER = 'Niehztog';

    const PARAMETERS = [
        '' => [
            'category' => [
                'name' => 'Category',
                'type' => 'list',
                'values' => [
                    'All' => 'all',
                    'Mario Kart 8 Deluxe' => 'mk8d',
                    'Splatoon 2' => 's2',
                    'Super Mario 3D All-Stars' => 'sm3as',
                    'Super Mario 3D World + Bowser’s Fury' => 'sm3wbf',
                    'Super Mario Bros. Wonder' => 'smbw',
                    'Super Mario Maker 2' => 'smm2',
                    'Super Mario Odyssey' => 'smo',
                    'Super Smash Bros. Ultimate' => 'ssbu',
                    'Switch Firmware' => 'sf',
                    'The Legend of Zelda: Link’s Awakening' => 'tlozla',
                    'The Legend of Zelda: Skyward Sword HD' => 'tlozss',
                    'The Legend of Zelda: Tears of the Kingdom' => 'tloztotk',
                    'Xenoblade Chronicles 2' => 'xc2',
                ],
                'defaultValue' => 'mk8d',
                'title' => 'Select category',
            ],
            'country' => [
                'name' => 'Country',
                'type' => 'list',
                'values' => [
                    'België' => 'be/nl',
                    'Belgique' => 'be/fr',
                    'Deutschland' => 'de',
                    'España' => 'es',
                    'France' => 'fr',
                    'Italia' => 'it',
                    'Nederland' => 'nl',
                    'Österreich' => 'at',
                    'Portugal' => 'pt',
                    'Schweiz' => 'ch/de',
                    'Suisse' => 'ch/fr',
                    'Svizzera' => 'ch/it',
                    'UK & Ireland' => 'co.uk',
                ],
                'defaultValue' => 'co.uk',
                'title' => 'Select your country',
            ],
        ],
    ];

    const CACHE_TIMEOUT = 3600;

    // Page paths per language, relative to https://www.nintendo.com/<locale>/
    const FEED_SOURCE_URL = [
        'mk8d' => [
            'de' => 'Support/Nintendo-Switch/Spiele-Updates/Das-Aktualisieren-von-Mario-Kart-8-Deluxe-1482895.html',
            'es' => 'Ayuda/Nintendo-Switch/Actualizaciones-de-juegos/Como-actualizar-Mario-Kart-8-Deluxe-1482895.html',
            'fr' => 'Assistance/Nintendo-Switch/Mises-a-jour-des-logiciels/Comment-mettre-a-jour-Mario-Kart-8-Deluxe-1482895.html',
            'it' => 'Assistenza/Nintendo-Switch/Aggiornamenti-dei-giochi/Come-aggiornare-Mario-Kart-8-Deluxe-1482895.html',
            'nl' => 'Support/Nintendo-Switch/Software-updates/Zo-voer-je-een-update-voor-Mario-Kart-8-Deluxe-uit-1482895.html',
            'pt' => 'Assistencia/Nintendo-Switch/Atualizacoes-para-jogos/Como-atualizar-Mario-Kart-8-Deluxe-1482895.html',
            'en' => 'Support/Nintendo-Switch/Game-Updates/How-to-Update-Mario-Kart-8-Deluxe-1482895.html',
        ],
        's2' => [
            'de' => 'Support/Nintendo-Switch/Spiele-Updates/Software-Updates-fur-Splatoon-2-1482897.html',
            'es' => 'Ayuda/Nintendo-Switch/Actualizaciones-de-juegos/Como-actualizar-Splatoon-2-1482897.html',
            'fr' => 'Assistance/Nintendo-Switch/Mises-a-jour-des-logiciels/Comment-mettre-a-jour-Splatoon-2-1482897.html',
            'it' => 'Assistenza/Nintendo-Switch/Aggiornamenti-dei-giochi/Come-aggiornare-Splatoon-2-1482897.html',
            'nl' => 'Support/Nintendo-Switch/Software-updates/Zo-werk-je-Splatoon-2-bij-1482897.html',
            'pt' => 'Assistencia/Nintendo-Switch/Atualizacoes-para-jogos/Como-atualizar-Splatoon-2-1482897.html',
            'en' => 'Support/Nintendo-Switch/Game-Updates/How-to-Update-Splatoon-2-1482897.html',
        ],
        'sm3as' => [
            'de' => 'Support/Nintendo-Switch/Spiele-Updates/Das-Aktualisieren-von-Super-Mario-3D-All-Stars--1844226.html',
            'es' => 'Ayuda/Nintendo-Switch/Actualizaciones-de-juegos/Como-actualizar-Super-Mario-3D-All-Stars-1844226.html',
            'fr' => 'Assistance/Nintendo-Switch/Mises-a-jour-des-logiciels/Comment-mettre-a-jour-Super-Mario-3D-All-Stars-1844226.html',
            'it' => 'Assistenza/Nintendo-Switch/Aggiornamenti-dei-giochi/Come-aggiornare-Super-Mario-3D-All-Stars-1844226.html',
            'nl' => 'Support/Nintendo-Switch/Software-updates/Zo-werk-je-Update-Super-Mario-3D-All-Stars-bij-1844226.html',
            'pt' => 'Assistencia/Nintendo-Switch/Atualizacoes-para-jogos/Como-atualizar-Super-Mario-3D-All-Stars-1844226.html',
            'en' => 'Support/Nintendo-Switch/Game-Updates/How-to-Update-Super-Mario-3D-All-Stars-1844226.html',
        ],
        'sm3wbf' => [
            'de' => 'Support/Nintendo-Switch/Spiele-Updates/Das-Aktualisieren-von-Super-Mario-3D-World-Bowser-s-Fury--1920668.html',
            'es' => 'Ayuda/Nintendo-Switch/Actualizaciones-de-juegos/Como-actualizar-Super-Mario-3D-World-Bowser-s-Fury-1920668.html',
            'pt' => 'Assistencia/Nintendo-Switch/Atualizacoes-para-jogos/Como-atualizar-Super-Mario-3D-World-Bowser-s-Fury-1920668.html',
            'en' => 'Support/Nintendo-Switch/Game-Updates/How-to-Update-Super-Mario-3D-World-Bowser-s-Fury-1920668.html',
        ],
        'smbw' => [
            'de' => 'Support/Nintendo-Switch/Spiele-Updates/Das-Aktualisieren-von-Super-Mario-Bros-Wonder--2485410.html',
            'es' => 'Ayuda/Nintendo-Switch/Actualizaciones-de-juegos/Como-actualizar-Super-Mario-Bros-Wonder-2485410.html',
            'fr' => 'Assistance/Nintendo-Switch/Mises-a-jour-des-logiciels/Comment-mettre-a-jour-Super-Mario-Bros-Wonder--2485410.html',
            'it' => 'Assistenza/Nintendo-Switch/Aggiornamenti-dei-giochi/Come-aggiornare-Super-Mario-Bros-Wonder-2485410.html',
            'nl' => 'Support/Nintendo-Switch/Software-updates/Zo-werk-je-Super-Mario-Bros-Wonder-bij-2485410.html',
            'pt' => 'Assistencia/Nintendo-Switch/Atualizacoes-para-jogos/Como-atualizar-Super-Mario-Bros-Wonder-2485410.html',
            'en' => 'Support/Nintendo-Switch/Game-Updates/How-to-Update-Super-Mario-Bros-Wonder-2485410.html',
        ],
        'smm2' => [
            'de' => 'Support/Nintendo-Switch/Spiele-Updates/Software-Updates-fur-Super-Mario-Maker-2-1586745.html',
            'es' => 'Ayuda/Nintendo-Switch/Actualizaciones-de-juegos/Como-actualizar-Super-Mario-Maker-2-1586745.html',
            'fr' => 'Assistance/Nintendo-Switch/Mises-a-jour-des-logiciels/Comment-mettre-a-jour-Super-Mario-Maker-2-1586745.html',
            'it' => 'Assistenza/Nintendo-Switch/Aggiornamenti-dei-giochi/Come-aggiornare-Super-Mario-Maker-2-1586745.html',
            'nl' => 'Support/Nintendo-Switch/Software-updates/Zo-werk-je-Super-Mario-Maker-2-bij-1586745.html',
            'pt' => 'Assistencia/Nintendo-Switch/Atualizacoes-para-jogos/Como-atualizar-Super-Mario-Maker-2-1586745.html',
            'en' => 'Support/Nintendo-Switch/Game-Updates/How-to-Update-Super-Mario-Maker-2-1586745.html',
        ],
        'smo' => [
            'de' => 'Support/Nintendo-Switch/Spiele-Updates/Das-Aktualisieren-von-Super-Mario-Odyssey--1482901.html',
            'es' => 'Ayuda/Nintendo-Switch/Actualizaciones-de-juegos/Como-actualizar-Super-Mario-Odyssey-1482901.html',
            'fr' => 'Assistance/Nintendo-Switch/Mises-a-jour-des-logiciels/Comment-mettre-a-jour-Super-Mario-Odyssey-1482901.html',
            'it' => 'Assistenza/Nintendo-Switch/Aggiornamenti-dei-giochi/Come-aggiornare-Super-Mario-Odyssey-1482901.html',
            'nl' => 'Support/Nintendo-Switch/Software-updates/Zo-werk-je-Super-Mario-Odyssey-bij-1482901.html',
            'pt' => 'Assistencia/Nintendo-Switch/Atualizacoes-para-jogos/Como-atualizar-Super-Mario-Odyssey-1482901.html',
            'en' => 'Support/Nintendo-Switch/Game-Updates/How-to-Update-Super-Mario-Odyssey-1482901.html',
        ],
        'ssbu' => [
            'de' => 'Support/Nintendo-Switch/Spiele-Updates/So-fuhren-Sie-ein-Update-fur-Super-Smash-Bros-Ultimate-durch-1484130.html',
            'es' => 'Ayuda/Nintendo-Switch/Actualizaciones-de-juegos/Como-actualizar-Super-Smash-Bros-Ultimate-1484130.html',
            'fr' => 'Assistance/Nintendo-Switch/Mises-a-jour-des-logiciels/Comment-mettre-a-jour-Super-Smash-Bros-Ultimate-1484130.html',
            'it' => 'Assistenza/Nintendo-Switch/Aggiornamenti-dei-giochi/Come-aggiornare-Super-Smash-Bros-Ultimate-1484130.html',
            'nl' => 'Support/Nintendo-Switch/Software-updates/Zo-werk-je-Super-Smash-Bros-Ultimate-bij-1484130.html',
            'pt' => 'Assistencia/Nintendo-Switch/Atualizacoes-para-jogos/Como-atualizar-Super-Smash-Bros-Ultimate-1484130.html',
            'en' => 'Support/Nintendo-Switch/Game-Updates/How-to-Update-Super-Smash-Bros-Ultimate-1484130.html',
        ],
        'sf' => [
            'de' => 'Support/Fehlersuche/Informationen-zu-System-Updates-fur-Nintendo-Switch-1445507.html',
            'es' => 'Ayuda/Localizacion-y-resolucion-de-problemas/Historial-de-actualizaciones-de-Nintendo-Switch-1445507.html',
            'fr' => 'Assistance/Depannage/Informations-sur-la-mise-a-jour-de-la-console-Nintendo-Switch-1445507.html',
            'it' => 'Assistenza/Risoluzione-dei-problemi/Informazioni-sugli-aggiornamenti-della-console-Nintendo-Switch-1445507.html',
            'nl' => 'Support/Problemen-oplossen/Informatie-over-systeemupdates-voor-de-Nintendo-Switch-1445507.html',
            'pt' => 'Assistencia/Resolucao-de-problemas/Informacoes-sobre-as-atualizacoes-da-Nintendo-Switch-1445507.html',
            'en' => 'Support/Troubleshooting/Nintendo-Switch-System-Update-Information-1445507.html',
        ],
        'tlozla' => [
            'de' => 'Support/Nintendo-Switch/Spiele-Updates/Das-Aktualisieren-von-The-Legend-of-Zelda-Link-s-Awakening--1666739.html',
            'es' => 'Ayuda/Nintendo-Switch/Actualizaciones-de-juegos/Como-actualizar-The-Legend-of-Zelda-Link-s-Awakening-1666739.html',
            'fr' => 'Assistance/Nintendo-Switch/Mises-a-jour-des-logiciels/Comment-mettre-a-jour-The-Legend-of-Zelda-Link-s-Awakening-1666739.html',
            'it' => 'Assistenza/Nintendo-Switch/Aggiornamenti-dei-giochi/Come-aggiornare-The-Legend-of-Zelda-Link-s-Awakening-1666739.html',
            'nl' => 'Support/Nintendo-Switch/Software-updates/Zo-werk-je-The-Legend-of-Zelda-Link-s-Awakening-bij-1666739.html',
            'pt' => 'Assistencia/Nintendo-Switch/Atualizacoes-para-jogos/Como-atualizar-The-Legend-of-Zelda-Link-s-Awakening-1666739.html',
            'en' => 'Support/Nintendo-Switch/Game-Updates/How-to-Update-The-Legend-of-Zelda-Link-s-Awakening-1666739.html',
        ],
        'tlozss' => [
            'de' => 'Support/Nintendo-Switch/Spiele-Updates/Aktualisierung-von-The-Legend-of-Zelda-Skyward-Sword-HD-2022801.html',
            'es' => 'Ayuda/Nintendo-Switch/Actualizaciones-de-juegos/Como-actualizar-The-Legend-of-Zelda-Skyward-Sword-HD-2022801.html',
            'it' => 'Assistenza/Nintendo-Switch/Aggiornamenti-dei-giochi/Come-aggiornare-The-Legend-of-Zelda-Skyward-Sword-HD-2022801.html',
            'nl' => 'Support/Nintendo-Switch/Software-updates/Zo-voer-je-een-update-uit-voor-The-Legend-of-Zelda-Skyward-Sword-HD-2022801.html',
            'pt' => 'Assistencia/Nintendo-Switch/Atualizacoes-para-jogos/Como-atualizar-The-Legend-of-Zelda-Skyward-Sword-HD-2022801.html',
            'en' => 'Support/Nintendo-Switch/Game-Updates/How-to-Update-The-Legend-of-Zelda-Skyward-Sword-HD-2022801.html',
        ],
        'tloztotk' => [
            'de' => 'Support/Nintendo-Switch/Spiele-Updates/Das-Aktualisieren-von-The-Legend-of-Zelda-Tears-of-the-Kingdom--2388231.html',
            'es' => 'Ayuda/Nintendo-Switch/Actualizaciones-de-juegos/Como-actualizar-The-Legend-of-Zelda-Tears-of-the-Kingdom-2388231.html',
            'fr' => 'Assistance/Nintendo-Switch/Mises-a-jour-des-logiciels/Comment-mettre-a-jour-The-Legend-of-Zelda-Tears-of-the-Kingdom-2388231.html',
            'it' => 'Assistenza/Nintendo-Switch/Aggiornamenti-dei-giochi/Come-aggiornare-The-Legend-of-Zelda-The-Legend-of-Zelda-Tears-of-the-Kingdom-2388231.html',
            'nl' => 'Support/Nintendo-Switch/Software-updates/Zo-werk-je-The-Legend-of-Zelda-The-Legend-of-Zelda-Tears-of-the-Kingdom-bij-2388231.html',
            'pt' => 'Assistencia/Nintendo-Switch/Atualizacoes-para-jogos/Como-atualizar-The-Legend-of-Zelda-Tears-of-the-Kingdom-2388231.html',
            'en' => 'Support/Nintendo-Switch/Game-Updates/How-to-Update-The-Legend-of-Zelda-Tears-of-the-Kingdom-2388231.html',
        ],
        'xc2' => [
            'de' => 'Support/Nintendo-Switch/Spiele-Updates/Das-Aktualisieren-von-Xenoblade-Chronicles-2--1482905.html',
            'es' => 'Ayuda/Nintendo-Switch/Actualizaciones-de-juegos/Como-actualizar-Xenoblade-Chronicles-2-1482905.html',
            'fr' => 'Assistance/Nintendo-Switch/Mises-a-jour-des-logiciels/Comment-mettre-a-jour-Xenoblade-Chronicles-2-1482905.html',
            'it' => 'Assistenza/Nintendo-Switch/Aggiornamenti-dei-giochi/Come-aggiornare-Xenoblade-Chronicles-2-1482905.html',
            'nl' => 'Support/Nintendo-Switch/Software-updates/Zo-werk-je-Xenoblade-Chronicles-2-bij-1482905.html',
            'pt' => 'Assistencia/Nintendo-Switch/Atualizacoes-para-jogos/Como-Atualizar-Xenoblade-Chronicles-2-1482905.html',
            'en' => 'Support/Nintendo-Switch/Game-Updates/How-to-Update-Xenoblade-Chronicles-2-1482905.html',
        ],
    ];

    const XPATH_EXPRESSION_ITEM = '//div[@class="col-xs-12 content"]/div[starts-with(@id,"v") and @class="collapse"]';

    const XPATH_EXPRESSION_ITEM_FIRMWARE = '//div[@id="latest" and @class="collapse" and @rel="1"]';

    const XPATH_EXPRESSION_ITEM_TITLE = '(.//h2[1] | .//strong[1])[1]/node()';

    const XPATH_EXPRESSION_ITEM_CONTENT = '.';

    const XPATH_EXPRESSION_ITEM_URI = '//link[@rel="canonical"]/@href';

    // const XPATH_EXPRESSION_ITEM_AUTHOR = '';
    const XPATH_EXPRESSION_ITEM_TIMESTAMP_PART = 'substring-after(//a[@class="collapse_link collapsed" and @data-target="#{{id_here}}"]/text(), "{{label_here}}")';

    const XPATH_EXPRESSION_ITEM_TIMESTAMP = 'substring(' . self::XPATH_EXPRESSION_ITEM_TIMESTAMP_PART . ', 1, string-length('
        . self::XPATH_EXPRESSION_ITEM_TIMESTAMP_PART . ') - 1)';

    // const XPATH_EXPRESSION_ITEM_ENCLOSURES = '';
    // const XPATH_EXPRESSION_ITEM_CATEGORIES = '';
    const SETTING_FIX_ENCODING = false;

    const SETTING_USE_RAW_ITEM_CONTENT = true;

    private const GAME_COUNTRY_DATE_SUBSTRING_PART = [
        'mk8d' => [
            'de' => 'eröffentlicht am ',
            'es' => 'isponible desde el ',
            'fr' => 'atée du ',
            'it' => 'ilasciata il ',
            'nl' => 'itgebracht op ',
            'pt' => 'ançada a ',
            'en' => 'eleased ',
        ],
        's2' => [
            'de' => 'eröffentlicht am ',
            'es' => 'isponible desde el ',
            'fr' => 'atée du ',
            'it' => 'istribuita il ',
            'nl' => 'itgebracht op ',
            'pt' => 'ançada no dia ',
            'en' => 'eleased ',
        ],
        'sm3as' => [
            'de' => 'eröffentlicht am ',
            'es' => 'isponible desde el ',
            'fr' => 'ubliée le ',
            'it' => 'istribuita il ',
            'nl' => 'itgebracht op ',
            'pt' => 'ançada a ',
            'en' => 'eleased ',
        ],
        'sm3wbf' => [
            'de' => 'eröffentlicht am ',
            'es' => ' el ',
            'pt' => 'ançada a ',
            'en' => 'eleased ',
        ],
        'smbw' => [
            'de' => 'eröffentlicht am ',
            'es' => 'isponible desde el ',
            'fr' => 'atée du ',
            'it' => 'istribuita il ',
            'nl' => 'itgebracht op ',
            'pt' => 'ançada a ',
            'en' => 'eleased ',
        ],
        'smm2' => [
            'de' => 'eröffentlicht am ',
            'es' => 'isponible desde el ',
            'fr' => 'ubliée le ',
            'it' => 'istribuita il ',
            'nl' => 'itgebracht op ',
            'pt' => 'ançada no dia ',
            'en' => 'eleased ',
        ],
        'smo' => [
            'de' => 'eröffentlicht am ',
            'es' => 'isponible desde el ',
            'fr' => 'atée du ',
            'it' => 'istribuita il ',
            'nl' => 'itgebracht op ',
            'pt' => 'ançada a ',
            'en' => 'eleased ',
        ],
        'ssbu' => [
            'de' => 'eröffentlicht am ',
            'es' => 'isponible desde el ',
            'fr' => 'atée du ',
            'it' => 'istribuita il ',
            'nl' => 'itgebracht op ',
            'pt' => 'ançada a ',
            'en' => 'eleased ',
        ],
        'sf' => [
            'de' => 'eröffentlicht am ',
            'es' => 'isponible desde el ',
            'fr' => 'atée du ',
            'it' => 'istribuita il ',
            'nl' => 'itgebracht op ',
            'pt' => 'ançada a ',
            'en' => 'eleased ',
        ],
        'tlozla' => [
            'de' => 'eröffentlicht ',
            'es' => 'isponible desde el ',
            'fr' => 'atée du ',
            'it' => 'istribuita il ',
            'nl' => 'itgegeven op ',
            'pt' => 'ançada a ',
            'en' => 'eleased ',
        ],
        'tlozss' => [
            'de' => 'eröffentlicht am ',
            'es' => 'isponible desde el ',
            'it' => "ubblicata l'",
            'nl' => 'itgebracht op ',
            'pt' => 'ançada a ',
            'en' => 'eleased ',
        ],
        'tloztotk' => [
            'de' => 'eröffentlicht am ',
            'es' => 'isponible desde el ',
            'fr' => 'atée du ',
            'it' => 'ubblicata ',
            'nl' => 'itgebracht op ',
            'pt' => 'ançada a ',
            'en' => 'eleased ',
        ],
        'xc2' => [
            'de' => 'eröffentlicht am ',
            'es' => 'istribuida el ',
            'fr' => 'atée du ',
            'it' => 'istribuita il ',
            'nl' => 'itgebracht op ',
            'pt' => 'ançada a ',
            'en' => 'eleased ',
        ],
    ];

    private const GAME_COUNTRY_DATE_FORMAT = [
        'mk8d' => [
            'de' => 'd.m.y',
            'es' => 'd-m-y',
            'fr' => 'd/m/Y',
            'it' => 'd/m/y',
            'nl' => 'd m Y',
            'pt' => 'd/m/y',
            'en' => 'd/m/y',
        ],
        's2' => [
            'de' => 'd.m.Y',
            'es' => 'd-m-Y',
            'fr' => 'd/m/y',
            'it' => 'd/m/y',
            'nl' => 'd/m/y',
            'pt' => 'd/m/y',
            'en' => 'd F Y',
        ],
        'sm3as' => [
            'de' => 'j. m Y',
            'es' => 'j \d\e m \d\e Y',
            'fr' => 'j m Y',
            'it' => 'j m Y',
            'nl' => 'j m Y',
            'pt' => 'j \d\e m \d\e Y',
            'en' => 'j F Y',
        ],
        'sm3wbf' => [
            'de' => 'd.m.y',
            'es' => 'd-m-y',
            'pt' => 'd/m/y',
            'en' => 'm j, Y',
        ],
        'smbw' => [
            'de' => 'd. m Y',
            'es' => 'j \d\e m \d\e Y',
            'fr' => 'd/m/Y',
            'it' => 'j m Y',
            'nl' => 'd m Y',
            'pt' => 'j \d\e m \d\e Y',
            'en' => 'j F Y',
        ],
        'smm2' => [
            'de' => 'd.m.Y',
            'es' => 'd-m-Y',
            'fr' => 'd/m/Y',
            'it' => 'd/m/Y',
            'nl' => 'd m Y',
            'pt' => 'd/m/y',
            'en' => 'd/m/y',
        ],
        'smo' => [
            'de' => 'd.m.Y',
            'es' => 'd-m-Y',
            'fr' => 'd/m/Y',
            'it' => 'd/m/y',
            'nl' => 'd m Y',
            'pt' => 'd/m/y',
            'en' => 'd/m/y',
        ],
        'ssbu' => [
            'de' => 'd. m Y',
            'es' => 'j \d\e m \d\e Y',
            'fr' => 'j m Y',
            'it' => 'j m Y',
            'nl' => 'd m Y',
            'pt' => 'd/m/Y',
            'en' => 'j F Y',
        ],
        'sf' => [
            'de' => 'd.m.Y',
            'es' => 'd-m-y',
            'fr' => 'd/m/Y',
            'it' => 'd/m/Y',
            'nl' => 'd m Y',
            'pt' => 'd/m/Y',
            'en' => 'd/m/Y',
        ],
        'tlozla' => [
            'de' => 'd. m Y',
            'es' => 'j m \d\e Y',
            'fr' => 'd/m/y',
            'it' => 'j m Y',
            'nl' => 'd m Y',
            'pt' => 'j \d\e m \d\e Y',
            'en' => 'j F y',
        ],
        'tlozss' => [
            'de' => 'd. m Y',
            'es' => 'j \d\e m \d\e Y',
            'it' => 'j m Y',
            'nl' => 'd m Y',
            'pt' => 'j \d\e m \d\e Y',
            'en' => 'j F Y',
        ],
        'tloztotk' => [
            'de' => 'd. m Y',
            'es' => 'j \d\e m \d\e Y',
            'fr' => 'j m Y',
            'it' => 'j m Y',
            'nl' => 'd m Y',
            'pt' => 'j \d\e m \d\e Y',
            'en' => 'j F Y',
        ],
        'xc2' => [
            'de' => 'd.m.y',
            'es' => 'd-m-y',
            'fr' => 'd/m/Y',
            'it' => 'd/m/y',
            'nl' => 'd m Y',
            'pt' => 'd/m/y',
            'en' => 'd/m/y',
        ],
    ];

    private const FOREIGN_MONTH_NAMES = [
        'nl' => [
            '01' => 'januari',
            '02' => 'februari',
            '03' => 'maart',
            '04' => 'april',
            '05' => 'mei',
            '06' => 'juni',
            '07' => 'juli',
            '08' => 'augustus',
            '09' => 'september',
            '10' => 'oktober',
            '11' => 'november',
            '12' => 'december'
        ],
        'fr' => [
            '01' => 'janvier',
            '02' => 'février',
            '03' => 'mars',
            '04' => 'avril',
            '05' => 'mai',
            '06' => 'juin',
            '07' => 'juillet',
            '08' => 'août',
            '09' => 'septembre',
            '10' => 'octobre',
            '11' => 'novembre',
            '12' => 'décembre'
        ],
        'de' => [
            '01' => 'Januar',
            '02' => 'Februar',
            '03' => 'März',
            '04' => 'April',
            '05' => 'Mai',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'August',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Dezember'
        ],
        'es' => [
            '01' => 'enero',
            '02' => 'febrero',
            '03' => 'marzo',
            '04' => 'abril',
            '05' => 'mayo',
            '06' => 'junio',
            '07' => 'julio',
            '08' => 'agosto',
            '09' => 'septiembre',
            '10' => 'octubre',
            '11' => 'noviembre',
            '12' => 'diciembre'
        ],
        'it' => [
            '01' => 'gennaio',
            '02' => 'febbraio',
            '03' => 'marzo',
            '04' => 'aprile',
            '05' => 'maggio',
            '06' => 'giugno',
            '07' => 'luglio',
            '08' => 'agosto',
            '09' => 'settembre',
            '10' => 'ottobre',
            '11' => 'novembre',
            '12' => 'dicembre'
        ],
        'pt' => [
            '01' => 'janeiro',
            '02' => 'fevereiro',
            '03' => 'março',
            '04' => 'abril',
            '05' => 'maio',
            '06' => 'junho',
            '07' => 'julho',
            '08' => 'agosto',
            '09' => 'setembro',
            '10' => 'outubro',
            '11' => 'novembro',
            '12' => 'dezembro'
        ],
        'en' => [
            '01' => 'January',
            '02' => 'February',
            '03' => 'March',
            '04' => 'April',
            '05' => 'May',
            '06' => 'June',
            '07' => 'July',
            '08' => 'August',
            '09' => 'September',
            '10' => 'October',
            '11' => 'November',
            '12' => 'December'
        ],
    ];

    private const COUNTRY_LOCALE = [
        'be/nl' => 'nl-be',
        'be/fr' => 'fr-be',
        'de' => 'de-de',
        'es' => 'es-es',
        'fr' => 'fr-fr',
        'it' => 'it-it',
        'nl' => 'nl-nl',
        'at' => 'de-at',
        'pt' => 'pt-pt',
        'ch/de' => 'de-ch',
        'ch/fr' => 'fr-ch',
        'ch/it' => 'it-ch',
        'co.uk' => 'en-gb',
    ];

    // Locale to use instead where a page is missing from just one locale of its language
    private const LOCALE_FALLBACK = [
        'tlozss' => [
            'de-ch' => 'de-de',
        ],
    ];

    private string $lastId = '';

    private string $currentCategory = '';

    private function getCurrentCategory(): string
    {
        if (empty($this->currentCategory)) {
            $category = $this->getInput('category');
            $this->currentCategory = empty($category) ? self::PARAMETERS['']['category']['defaultValue'] : $category;
        }
        return $this->currentCategory;
    }

    public function getIcon(): string
    {
        return 'https://www.nintendo.com/eu/media/images/01_website_elements/icons/favicon.ico';
    }

    public function getURI(): string
    {
        $category = $this->getInput('category');
        if ($category === 'all') {
            return self::URI;
        }
        return $this->getSourceUrl();
    }

    protected function provideFeedTitle(\DOMXPath $xpath): string
    {
        $category = $this->getInput('category');
        $categoryName = array_search($category, self::PARAMETERS['']['category']['values'], true);
        return $category === 'all' ? self::NAME : $categoryName . ' Software-Updates';
    }

    protected function getSourceUrl(): string
    {
        $category = $this->getCurrentCategory();
        return 'https://www.nintendo.com/' . $this->getLocale() . '/' . self::FEED_SOURCE_URL[$category][$this->getLanguage()];
    }

    protected function getExpressionItem(): string
    {
        $category = $this->getCurrentCategory();
        return $category === 'sf' ? self::XPATH_EXPRESSION_ITEM_FIRMWARE : self::XPATH_EXPRESSION_ITEM;
    }

    protected function getExpressionItemTimestamp(): ?string
    {
        if (empty($this->lastId)) {
            return null;
        }
        $category = $this->getCurrentCategory();
        $language = $this->getLanguage();
        return str_replace(
            ['{{id_here}}', '{{label_here}}'],
            [$this->lastId, self::GAME_COUNTRY_DATE_SUBSTRING_PART[$category][$language]],
            static::XPATH_EXPRESSION_ITEM_TIMESTAMP
        );
    }

    protected function getExpressionItemCategories(): string
    {
        $category = $this->getCurrentCategory();
        $categoryName = array_search($category, self::PARAMETERS['']['category']['values'], true);
        return 'string("' . $categoryName . '")';
    }

    public function collectData(): void
    {
        $category = $this->getCurrentCategory();
        if ($category === 'all') {
            $allItems = [];
            foreach (self::PARAMETERS['']['category']['values'] as $catKey) {
                if ($catKey === 'all') {
                    continue;
                }
                $this->currentCategory = $catKey;
                $this->items = [];
                parent::collectData();
                $allItems = [...$allItems, ...$this->items];
            }
            $this->currentCategory = 'all';
            $this->items = $allItems;
        } else {
            parent::collectData();
        }
    }

    protected function formatItemTitle(string $value): ?string
    {
        // Strip release date, e.g. "Ver. 1.2.1 (Released 16 April 2026)" or "Versão 3.0.3 [Lançada no dia 07/02/24]"
        $value = preg_replace('~ [(\[].*~s', '', $value);
        if ($this->getInput('category') === 'all') {
            $category = $this->getCurrentCategory();
            $categoryName = array_search($category, self::PARAMETERS['']['category']['values'], true);
            return $categoryName . ' ' . $value;
        }
        return $value;
    }

    protected function formatItemContent(string $value): string
    {
        $result = preg_match('~<div class="collapse" id="([a-z0-9]+)" rel="1">(.*)</div>~', $value, $matches);
        if ($result === 1) {
            $this->lastId = $matches[1];
            return trim($matches[2]);
        }
        return $value;
    }

    protected function formatItemTimestamp(string $value): int
    {
        $category = $this->getCurrentCategory();
        $language = $this->getLanguage();

        $aMonthNames = self::FOREIGN_MONTH_NAMES[$language] ?? null;
        if ($aMonthNames !== null) {
            $value = str_replace(array_values($aMonthNames), array_map(strval(...), array_keys($aMonthNames)), $value);
        }
        $value = str_replace('­', '-', $value);
        $value = str_replace('--', '-', $value);

        $date = \DateTime::createFromFormat(self::GAME_COUNTRY_DATE_FORMAT[$category][$language], $value);
        if (($date === false || (int) $date->format('Y') < 1000) && preg_match('~(\d{1,2})\D+(\d{1,2})\D+(\d{2,4})~', $value, $matches)) {
            $year = (int) $matches[3];
            $year += $year < 100 ? 2000 : 0;
            if (checkdate((int) $matches[2], (int) $matches[1], $year)) {
                $date = (new \DateTime())->setDate($year, (int) $matches[2], (int) $matches[1]);
            }
        }
        if ($date === false) {
            $date = new \DateTime('now');
        }
        return $date->getTimestamp();
    }

    protected function generateItemId(array $item): string
    {
        return $this->getCurrentCategory() . '-' . $this->lastId;
    }

    /**
     * nintendo.com locale of the current category's page, e.g. de-ch
     */
    private function getLocale(): string
    {
        $category = $this->getCurrentCategory();
        $locale = self::COUNTRY_LOCALE[$this->getInput('country') ?? ''] ?? 'en-gb';
        $locale = self::LOCALE_FALLBACK[$category][$locale] ?? $locale;
        // Not every page is translated into every language
        return isset(self::FEED_SOURCE_URL[$category][substr($locale, 0, 2)]) ? $locale : 'en-gb';
    }

    private function getLanguage(): string
    {
        return substr($this->getLocale(), 0, 2);
    }
}
