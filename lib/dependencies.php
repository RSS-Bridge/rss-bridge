<?php

declare(strict_types=1);

$container = new Container();

$container[TestAction::class] = fn() => new TestAction();

$container[ConnectivityAction::class] = fn($c) => new ConnectivityAction($c['bridge_factory']);

$container[DetectAction::class] = fn($c) => new DetectAction($c['bridge_factory']);

$container[DisplayAction::class] = fn($c) => new DisplayAction($c['cache'], $c['logger'], $c['bridge_factory']);

$container[FindfeedAction::class] = fn($c) => new FindfeedAction($c['bridge_factory']);

$container[FrontpageAction::class] = fn($c) => new FrontpageAction($c['bridge_factory']);

$container[HealthAction::class] = fn() => new HealthAction();

$container[ListAction::class] = fn($c) => new ListAction($c['bridge_factory']);

$container['bridge_factory'] = fn($c) => new BridgeFactory($c['cache'], $c['logger']);


$container['http_client'] = fn() => new CurlHttpClient();

$container['cache_factory'] = fn($c) => new CacheFactory($c['logger']);

$container['logger'] = function () {
    $logger = new SimpleLogger('rssbridge');
    if (Configuration::getConfig('system', 'env') === 'dev') {
        $logger->addHandler(new ErrorLogHandler(Logger::DEBUG));
    } else {
        $logger->addHandler(new ErrorLogHandler(Logger::INFO));
    }

    $file_path  = Configuration::getConfig('logging', 'file_path');
    $file_level = Configuration::getConfig('logging', 'file_level');
    if ($file_path && $file_level) {
        $level = array_flip(Logger::LEVEL_NAMES)[strtoupper($file_level)];
        $logger->addHandler(new StreamHandler($file_path, $level));
    }

    return $logger;
};

$container['cache'] = function ($c) {
    /** @var CacheFactory $cacheFactory */
    $cacheFactory = $c['cache_factory'];
    $cache = $cacheFactory->create(Configuration::getConfig('cache', 'type'));
    return $cache;
};

return $container;
