<?php

declare(strict_types=1);

$container = new Container();

$container[TestAction::class] = fn (): TestAction => new TestAction();

$container[ConnectivityAction::class] = fn (Container $c): ConnectivityAction => new ConnectivityAction($c['bridge_factory']);

$container[DetectAction::class] = fn (Container $c): DetectAction => new DetectAction($c['bridge_factory']);

$container[DisplayAction::class] = fn (Container $c): DisplayAction => new DisplayAction($c['cache'], $c['logger'], $c['bridge_factory']);

$container[FindfeedAction::class] = fn (Container $c): FindfeedAction => new FindfeedAction($c['bridge_factory']);

$container[FrontpageAction::class] = fn (Container $c): FrontpageAction => new FrontpageAction($c['bridge_factory']);

$container[HealthAction::class] = fn (): HealthAction => new HealthAction();

$container[ListAction::class] = fn (Container $c): ListAction => new ListAction($c['bridge_factory']);

$container['bridge_factory'] = fn (Container $c): BridgeFactory => new BridgeFactory($c['cache'], $c['logger']);

$container['http_client'] = fn (): CurlHttpClient => new CurlHttpClient();

$container['cache_factory'] = fn (Container $c): CacheFactory => new CacheFactory($c['logger']);

$container['logger'] = function (): SimpleLogger {
    $logger = new SimpleLogger('rssbridge');
    if (Configuration::getConfig('system', 'env') === 'dev') {
        $logger->addHandler(new ErrorLogHandler(Logger::DEBUG));
    } else {
        $logger->addHandler(new ErrorLogHandler(Logger::INFO));
    }

    $file_path = Configuration::getConfig('logging', 'file_path');
    $file_level = Configuration::getConfig('logging', 'file_level');
    if ($file_path && $file_level) {
        $level = array_flip(Logger::LEVEL_NAMES)[strtoupper($file_level)];
        $logger->addHandler(new StreamHandler($file_path, $level));
    }

    return $logger;
};

$container['cache'] = function (Container $c): CacheInterface {
    /** @var CacheFactory $cacheFactory */
    $cacheFactory = $c['cache_factory'];
    return $cacheFactory->create(Configuration::getConfig('cache', 'type'));
};

return $container;
