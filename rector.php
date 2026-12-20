<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\Assign\RemoveUnusedVariableAssignRector;
use Rector\DeadCode\Rector\If_\RemoveOverriddenAssignBeforeIfElseRector;
use Rector\DeadCode\Rector\Stmt\RemoveUnreachableStatementRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/actions',
        __DIR__ . '/bridges',
        __DIR__ . '/caches',
        __DIR__ . '/formats',
        __DIR__ . '/lib',
        __DIR__ . '/middlewares',
        __DIR__ . '/tests',
        __DIR__ . '/index.php',
    ])
    ->withSkip([
        __DIR__ . '/lib/parsedown',
        __DIR__ . '/lib/php-urljoin',
        __DIR__ . '/lib/simplehtmldom',

        // keep assigns that carry a comment
        RemoveUnusedVariableAssignRector::class => [
            __DIR__ . '/lib/TwitterClient.php',
        ],
        // temporarily disabled code
        RemoveUnreachableStatementRector::class => [
            __DIR__ . '/bridges/ReutersBridge.php',
            __DIR__ . '/bridges/VkBridge.php',
        ],
        RemoveOverriddenAssignBeforeIfElseRector::class => [
            __DIR__ . '/bridges/ReutersBridge.php',
        ],
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        typeDeclarationDocblocks: true,
        privatization: true,
        phpunitCodeQuality: true,
        phpunitNarrowAsserts: true,
        phpunitMockToStub: true,
    )
    ->withComposerBased()
    ->withImportNames(importShortClasses: false)
    ->withBootstrapFiles([__DIR__ . '/lib/bootstrap.php'])
    ->withPhpSets();
