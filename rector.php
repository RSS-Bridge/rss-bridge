<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\ClassMethod\InlineArrayReturnAssignRector;
use Rector\CodeQuality\Rector\ClassMethod\LocallyCalledStaticMethodToNonStaticRector;
use Rector\CodeQuality\Rector\FunctionLike\SimplifyUselessVariableRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\Assign\RemoveDoubleAssignRector;
use Rector\DeadCode\Rector\Assign\RemoveUnusedVariableAssignRector;
use Rector\DeadCode\Rector\Block\ReplaceBlockToItsStmtsRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPrivateMethodParameterRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPrivateMethodRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessReturnTagRector;
use Rector\DeadCode\Rector\Expression\SimplifyMirrorAssignRector;
use Rector\DeadCode\Rector\If_\RemoveOverriddenAssignBeforeIfElseRector;
use Rector\DeadCode\Rector\Stmt\RemoveUnreachableStatementRector;
use Rector\Php56\Rector\FuncCall\PowToExpRector;
use Rector\Php70\Rector\StmtsAwareInterface\IfIssetToCoalescingRector;
use Rector\Php70\Rector\Ternary\TernaryToNullCoalescingRector;
use Rector\Php71\Rector\List_\ListToArrayDestructRector;
use Rector\Php74\Rector\Assign\NullCoalescingOperatorRector;
use Rector\Php74\Rector\Closure\ClosureToArrowFunctionRector;
use Rector\Php74\Rector\If_\IfToNullCoalescingAssignRector;
use Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector;
use Rector\TypeDeclaration\Rector\ClassLike\AddVoidReturnTypeWhereNoReturnRector;
use Rector\TypeDeclaration\Rector\ClassMethod\BoolReturnTypeFromBooleanConstReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\PrivateMethodReturnTypeFromStrictNewArrayRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromReturnCastRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromReturnDirectArrayRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromReturnNewRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictTypedPropertyRector;
use Rector\TypeDeclaration\Rector\ClassMethod\StringReturnTypeFromStrictScalarReturnsRector;
use Rector\TypeDeclaration\Rector\Closure\AddClosureVoidReturnTypeWhereNoReturnRector;
use Rector\TypeDeclaration\Rector\Closure\ClosureReturnTypeRector;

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
        AddVoidReturnTypeWhereNoReturnRector::class => [
            __DIR__ . '/lib',
            __DIR__ . '/bridges/BarraqueiroBridgeAbstract.php',
            __DIR__ . '/bridges/CssSelectorBridge.php',
            __DIR__ . '/bridges/DanbooruBridge.php',
            __DIR__ . '/bridges/GelbooruBridge.php',
            __DIR__ . '/bridges/MoebooruBridge.php',
            __DIR__ . '/bridges/PepperBridgeAbstract.php',
            __DIR__ . '/bridges/Releases3DSBridge.php',
            __DIR__ . '/bridges/Shimmie2Bridge.php',
            __DIR__ . '/bridges/SitemapBridge.php',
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
        // keep the commented code
        ReplaceBlockToItsStmtsRector::class => [
            __DIR__ . '/bridges/AuctionetBridge.php',
        ],
        SimplifyMirrorAssignRector::class => [
            __DIR__ . '/bridges/KernelBugTrackerBridge.php',
        ],
        // used as 'ClassName' callable, see https://github.com/rectorphp/rector-src/pull/9222
        RemoveUnusedPrivateMethodRector::class => [
            __DIR__ . '/bridges/MixCloudBridge.php',
            __DIR__ . '/bridges/TwitterBridge.php',
            __DIR__ . '/bridges/TwitterV2Bridge.php',
        ],
        // handled in own pull-requests
        RemoveUselessReturnTagRector::class,
        SimplifyUselessVariableRector::class => [
            __DIR__ . '/bridges/MarktplaatsBridge.php',
            __DIR__ . '/bridges/ReporterreBridge.php',
            __DIR__ . '/lib/TwitterClient.php',
        ],
        // appends with [] and reads the array in a heredoc
        InlineArrayReturnAssignRector::class => [
            __DIR__ . '/bridges/InternetArchiveBridge.php',
        ],
        ReturnTypeFromReturnDirectArrayRector::class => [
            __DIR__ . '/lib',
        ],
        LocallyCalledStaticMethodToNonStaticRector::class,
    ])
    ->withPreparedSets(deadCode: true, codeQuality: true, typeDeclarations: true)
    ->withBootstrapFiles([__DIR__ . '/lib/bootstrap.php'])
    ->withRules([
        // types
        AddVoidReturnTypeWhereNoReturnRector::class,
        PrivateMethodReturnTypeFromStrictNewArrayRector::class,
        ReturnTypeFromReturnDirectArrayRector::class,
        StringReturnTypeFromStrictScalarReturnsRector::class,
        BoolReturnTypeFromBooleanConstReturnsRector::class,
        ReturnTypeFromReturnNewRector::class,
        ReturnTypeFromReturnCastRector::class,
        ReturnTypeFromStrictTypedPropertyRector::class,
        AddArrowFunctionReturnTypeRector::class,
        ClosureReturnTypeRector::class,
        AddClosureVoidReturnTypeWhereNoReturnRector::class,

        // php
        ClosureToArrowFunctionRector::class,
        IfToNullCoalescingAssignRector::class,
        NullCoalescingOperatorRector::class,
        TernaryToNullCoalescingRector::class,
        IfIssetToCoalescingRector::class,
        ListToArrayDestructRector::class,
        PowToExpRector::class,
    ]);
