<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\Array_\RemoveDuplicatedArrayKeyRector;
use Rector\DeadCode\Rector\Assign\RemoveDoubleAssignRector;
use Rector\DeadCode\Rector\Assign\RemoveUnusedVariableAssignRector;
use Rector\DeadCode\Rector\Class_\RemoveParentDelegatingClassMethodRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPrivateMethodParameterRector;
use Rector\DeadCode\Rector\Concat\RemoveConcatAutocastRector;
use Rector\DeadCode\Rector\Foreach_\RemoveUnusedForeachKeyRector;
use Rector\DeadCode\Rector\If_\RemoveAlwaysTrueIfConditionRector;
use Rector\DeadCode\Rector\If_\RemoveOverriddenAssignBeforeIfElseRector;
use Rector\DeadCode\Rector\Plus\RemoveDeadZeroAndOneOperationRector;
use Rector\DeadCode\Rector\Property\RemoveUnusedPrivatePropertyRector;
use Rector\DeadCode\Rector\PropertyProperty\RemoveNullPropertyInitializationRector;
use Rector\DeadCode\Rector\Stmt\RemoveUnreachableStatementRector;
use Rector\DeadCode\Rector\Switch_\RemoveDuplicatedCaseInSwitchRector;
use Rector\Php56\Rector\FuncCall\PowToExpRector;
use Rector\Php70\Rector\StmtsAwareInterface\IfIssetToCoalescingRector;
use Rector\Php70\Rector\Ternary\TernaryToNullCoalescingRector;
use Rector\Php71\Rector\List_\ListToArrayDestructRector;
use Rector\Php74\Rector\Assign\NullCoalescingOperatorRector;
use Rector\Php74\Rector\Closure\ClosureToArrowFunctionRector;
use Rector\Php74\Rector\If_\IfToNullCoalescingAssignRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddParamFromDimFetchKeyUseRector;
use Rector\TypeDeclaration\Rector\ClassLike\AddVoidReturnTypeWhereNoReturnRector;
use Rector\TypeDeclaration\Rector\Class_\ReturnTypeFromStrictTernaryRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromReturnDirectArrayRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictNewArrayRector;
use Rector\TypeDeclaration\Rector\ClassMethod\StrictArrayParamDimFetchRector;
use Rector\TypeDeclaration\Rector\ClassMethod\StringReturnTypeFromStrictStringReturnsRector;

// base bridges other bridges extend
$baseBridges = [
    __DIR__ . '/bridges/BarraqueiroBridgeAbstract.php',
    __DIR__ . '/bridges/CssSelectorBridge.php',
    __DIR__ . '/bridges/DanbooruBridge.php',
    __DIR__ . '/bridges/GelbooruBridge.php',
    __DIR__ . '/bridges/MoebooruBridge.php',
    __DIR__ . '/bridges/PepperBridgeAbstract.php',
    __DIR__ . '/bridges/Releases3DSBridge.php',
    __DIR__ . '/bridges/Shimmie2Bridge.php',
    __DIR__ . '/bridges/SitemapBridge.php',
];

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

        // base classes custom bridges and formats extend
        AddVoidReturnTypeWhereNoReturnRector::class => [__DIR__ . '/lib', ...$baseBridges],
        ReturnTypeFromStrictNewArrayRector::class => $baseBridges,
        ReturnTypeFromStrictTernaryRector::class => $baseBridges,
        StringReturnTypeFromStrictStringReturnsRector::class => $baseBridges,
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
        ReturnTypeFromReturnDirectArrayRector::class => [
            __DIR__ . '/lib',
        ],
    ])
    ->withPreparedSets(typeDeclarations: true)
    ->withBootstrapFiles([__DIR__ . '/lib/bootstrap.php'])
    ->withRules([

        // php
        ClosureToArrowFunctionRector::class,
        IfToNullCoalescingAssignRector::class,
        NullCoalescingOperatorRector::class,
        TernaryToNullCoalescingRector::class,
        IfIssetToCoalescingRector::class,
        ListToArrayDestructRector::class,
        PowToExpRector::class,

        // dead code
        RemoveUnusedForeachKeyRector::class,
        RemoveUnusedVariableAssignRector::class,
        RemoveDuplicatedCaseInSwitchRector::class,
        RemoveAlwaysTrueIfConditionRector::class,
        RemoveUnreachableStatementRector::class,
        RemoveNullPropertyInitializationRector::class,
        RemoveDoubleAssignRector::class,
        RemoveOverriddenAssignBeforeIfElseRector::class,
        RemoveUnusedPrivateMethodParameterRector::class,
        RemoveDeadZeroAndOneOperationRector::class,
        RemoveParentDelegatingClassMethodRector::class,
        RemoveUnusedPrivatePropertyRector::class,
        RemoveDuplicatedArrayKeyRector::class,
        RemoveConcatAutocastRector::class,
    ]);
