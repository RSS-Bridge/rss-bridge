<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\ClassMethod\InlineArrayReturnAssignRector;
use Rector\CodeQuality\Rector\ClassMethod\LocallyCalledStaticMethodToNonStaticRector;
use Rector\CodingStyle\Rector\Catch_\CatchExceptionNameMatchingTypeRector;
use Rector\CodingStyle\Rector\ClassLike\NewlineBetweenClassLikeStmtsRector;
use Rector\CodingStyle\Rector\ClassMethod\NewlineBeforeNewAssignSetRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\Assign\RemoveDoubleAssignRector;
use Rector\DeadCode\Rector\Assign\RemoveUnusedVariableAssignRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPrivateMethodParameterRector;
use Rector\DeadCode\Rector\If_\RemoveOverriddenAssignBeforeIfElseRector;
use Rector\DeadCode\Rector\Stmt\RemoveUnreachableStatementRector;
use Rector\Php73\Rector\String_\SensitiveHereNowDocRector;
use Rector\Php80\Rector\Switch_\ChangeSwitchToMatchRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddParamFromDimFetchKeyUseRector;
use Rector\TypeDeclaration\Rector\ClassMethod\StrictArrayParamDimFetchRector;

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
        // defines the functions, must not call them
        __DIR__ . '/lib/php8backports.php',

        // read as a string with $category[0]
        AddParamFromDimFetchKeyUseRector::class => [
            __DIR__ . '/bridges/ThePirateBayBridge.php',
        ],
        // gets a Container, not an array
        StrictArrayParamDimFetchRector::class => [
            __DIR__ . '/lib/dependencies.php',
            // string param reassigned to an array
            __DIR__ . '/bridges/CodebergBridge.php',
            __DIR__ . '/bridges/TelegramBridge.php',
        ],
        // keeps commented alternative feed urls
        RemoveDoubleAssignRector::class => [
            __DIR__ . '/bridges/FeedExpanderTestBridge.php',
        ],
        // keep assigns that carry a comment
        RemoveUnusedVariableAssignRector::class => [
            __DIR__ . '/bridges/AuctionetBridge.php',
            __DIR__ . '/bridges/TwitterV2Bridge.php',
            __DIR__ . '/lib/TwitterClient.php',
        ],
        // temporarily disabled code
        RemoveUnreachableStatementRector::class => [
            __DIR__ . '/bridges/ReutersBridge.php',
            __DIR__ . '/bridges/VkBridge.php',
        ],
        RemoveUnusedPrivateMethodParameterRector::class => [
            __DIR__ . '/bridges/ReutersBridge.php',
        ],
        RemoveOverriddenAssignBeforeIfElseRector::class => [
            __DIR__ . '/bridges/ReutersBridge.php',
        ],
        // appends with [] and reads the array in a heredoc
        InlineArrayReturnAssignRector::class => [
            __DIR__ . '/bridges/InternetArchiveBridge.php',
        ],
        // compares numeric strings to integers, match is strict
        ChangeSwitchToMatchRector::class => [
            __DIR__ . '/bridges/Releases3DSBridge.php',
        ],
        LocallyCalledStaticMethodToNonStaticRector::class,
        // keep heredoc labels as they are
        SensitiveHereNowDocRector::class,
        // keep empty lines and exception variable names as they are
        NewlineBetweenClassLikeStmtsRector::class,
        NewlineBeforeNewAssignSetRector::class,
        CatchExceptionNameMatchingTypeRector::class,
    ])
    ->withPreparedSets(deadCode: true, codeQuality: true, codingStyle: true, typeDeclarations: true, typeDeclarationDocblocks: true, privatization: true, phpunitCodeQuality: true)
    ->withComposerBased()
    ->withImportNames(importShortClasses: false)
    ->withBootstrapFiles([__DIR__ . '/lib/bootstrap.php'])
    ->withRules([
        \Rector\PHPUnit\PHPUnit100\Rector\Class_\StaticDataProviderClassMethodRector::class,
    ])
    ->withPhpSets();
