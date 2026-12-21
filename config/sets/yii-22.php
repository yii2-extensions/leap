<?php

declare(strict_types=1);

use PHPStan\Type\ArrayType;
use PHPStan\Type\BooleanType;
use PHPStan\Type\Constant\ConstantBooleanType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\NullType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\UnionType;
use PHPStan\Type\VoidType;
use Rector\Config\RectorConfig;
use Rector\TypeDeclaration\ValueObject\AddReturnTypeDeclaration;
use yii\leap\config\ApcCacheToApcuCacheRector;
use yii\leap\config\ObsoleteProperty;
use yii\leap\config\RemoveObsoletePropertyRector;
use yii\leap\constant\InlineRemovedClassConstantRector;
use yii\leap\constant\RemovedClassConstant;
use yii\leap\method\AddForwardedParameterRector;
use yii\leap\method\AddOverrideReturnTypeRector;
use yii\leap\method\ForwardedParameter;
use yii\leap\method\MakeOverridePublicRector;
use yii\leap\method\PublicMethod;
use yii\leap\name\InvalidParamExceptionTypeRector;

/**
 * Rector set for code that runs on Yii 22.0, referenced by `yii\leap\LeapSetList::YII_22`.
 *
 * Every rewrite targets an API that only Yii 22.0 provides, or removes code that only Yii 2.0.x accepts, so apply the
 * set once the application requires Yii 22.0. The rules check class hierarchies through classes that both Yii 2.0.x
 * and Yii 22.0 declare, and match removed classes by name, so they give the same result whichever of them the analyzed
 * project has installed.
 */
return static function (RectorConfig $rectorConfig): void {
    // `ApcCache` is replaced by `ApcuCache`, without the `useApcu` property.
    $rectorConfig->rule(ApcCacheToApcuCacheRector::class);

    // `InvalidParamException` is removed and `InvalidArgumentException` no longer extends it.
    $rectorConfig->rule(InvalidParamExceptionTypeRector::class);

    // Active Record population passes the query connection; overrides must accept and forward it.
    $rectorConfig->ruleWithConfiguration(
        AddForwardedParameterRector::class,
        [
            // `ActiveQuery::populate()` inherits the entry, as do the `ActiveQuery` subclasses of extensions.
            new ForwardedParameter('yii\db\Query', 'populate', 1, 'db'),
            new ForwardedParameter('yii\db\ActiveQueryTrait', 'createModels', 1, 'db'),
            new ForwardedParameter('yii\db\ActiveRecord', 'populateRecord', 2, 'db'),
            new ForwardedParameter('yii\db\ActiveRecord', 'getTableSchema', 0, 'db'),
        ],
    );

    // Native return types declared by Yii 22.0 on methods that Yii 2.0.x declares without one.
    $expression = new ObjectType('yii\db\ExpressionInterface');
    $stringOrFalse = new UnionType([new StringType(), new ConstantBooleanType(false)]);
    $returnTypes = [];

    // `ArrayAccess`, `Countable` and `IteratorAggregate` methods of the cookie, header and session collections.
    foreach (['yii\web\CookieCollection', 'yii\web\HeaderCollection', 'yii\web\Session'] as $collection) {
        $returnTypes = [
            ...$returnTypes,
            new AddReturnTypeDeclaration($collection, 'getIterator', new ObjectType('Traversable')),
            new AddReturnTypeDeclaration($collection, 'count', new IntegerType()),
            new AddReturnTypeDeclaration($collection, 'offsetExists', new BooleanType()),
            new AddReturnTypeDeclaration($collection, 'offsetGet', new MixedType(true)),
            new AddReturnTypeDeclaration($collection, 'offsetSet', new VoidType()),
            new AddReturnTypeDeclaration($collection, 'offsetUnset', new VoidType()),
        ];
    }

    $rectorConfig->ruleWithConfiguration(
        AddOverrideReturnTypeRector::class,
        [
            new AddReturnTypeDeclaration('yii\base\BaseObject', 'className', new StringType()),
            new AddReturnTypeDeclaration('yii\base\InlineAction', 'runWithParams', new MixedType(true)),
            new AddReturnTypeDeclaration('yii\db\conditions\InCondition', 'getOperator', new StringType()),
            new AddReturnTypeDeclaration(
                'yii\db\conditions\InCondition',
                'getColumn',
                new UnionType([new ArrayType(new MixedType(), new MixedType()), new StringType(), $expression]),
            ),
            new AddReturnTypeDeclaration(
                'yii\db\conditions\InCondition',
                'getValues',
                new UnionType(
                    [new ArrayType(new MixedType(), new MixedType()), new IntegerType(), new StringType(), $expression],
                ),
            ),
            new AddReturnTypeDeclaration('yii\db\conditions\InConditionBuilder', 'build', new StringType()),
            new AddReturnTypeDeclaration(
                'yii\db\conditions\InConditionBuilder',
                'buildValues',
                new ArrayType(new MixedType(), new MixedType()),
            ),
            new AddReturnTypeDeclaration(
                'yii\db\conditions\InConditionBuilder',
                'buildSubqueryInCondition',
                new StringType(),
            ),
            new AddReturnTypeDeclaration(
                'yii\db\conditions\InConditionBuilder',
                'buildCompositeInCondition',
                new StringType(),
            ),
            new AddReturnTypeDeclaration('yii\db\conditions\InConditionBuilder', 'getNullCondition', new StringType()),
            new AddReturnTypeDeclaration(
                'yii\db\oci\conditions\InConditionBuilder',
                'splitCondition',
                new UnionType([new StringType(), new NullType()]),
            ),
            new AddReturnTypeDeclaration('yii\db\mssql\PDO', 'lastInsertId', $stringOrFalse),
            new AddReturnTypeDeclaration('yii\db\mssql\PDO', 'beginTransaction', new BooleanType()),
            new AddReturnTypeDeclaration('yii\db\mssql\PDO', 'commit', new BooleanType()),
            new AddReturnTypeDeclaration('yii\db\mssql\PDO', 'rollBack', new BooleanType()),
            new AddReturnTypeDeclaration('yii\db\mssql\PDO', 'getAttribute', new MixedType(true)),
            new AddReturnTypeDeclaration('yii\db\mssql\DBLibPDO', 'lastInsertId', $stringOrFalse),
            new AddReturnTypeDeclaration('yii\db\mssql\DBLibPDO', 'getAttribute', new MixedType(true)),
            new AddReturnTypeDeclaration('yii\db\mssql\SqlsrvPDO', 'lastInsertId', $stringOrFalse),
            ...$returnTypes,
            new AddReturnTypeDeclaration(
                'yii\web\SessionHandler',
                'gc',
                new UnionType([new IntegerType(), new ConstantBooleanType(false)]),
            ),
            new AddReturnTypeDeclaration('yii\web\SessionHandler', 'read', $stringOrFalse),
            new AddReturnTypeDeclaration('yii\web\SessionIterator', 'rewind', new VoidType()),
            new AddReturnTypeDeclaration('yii\web\SessionIterator', 'key', new MixedType(true)),
            new AddReturnTypeDeclaration('yii\web\SessionIterator', 'current', new MixedType(true)),
            new AddReturnTypeDeclaration('yii\web\SessionIterator', 'next', new VoidType()),
            new AddReturnTypeDeclaration('yii\web\SessionIterator', 'valid', new BooleanType()),
        ],
    );

    // `Captcha::getClientOptions()` is public, so a protected override is a fatal error.
    $rectorConfig->ruleWithConfiguration(
        MakeOverridePublicRector::class,
        [new PublicMethod('yii\captcha\Captcha', 'getClientOptions')],
    );

    // Removed properties whose value behaves on Yii 2.0.x as Yii 22.0 does without them.
    $rectorConfig->ruleWithConfiguration(
        RemoveObsoletePropertyRector::class,
        [
            // The default `commandClass` lets `commandMap` choose the command class, as Yii 22.0 always does.
            new ObsoleteProperty('yii\db\Connection', 'commandClass', 'yii\db\Command'),
            // JSON and array support are always enabled on Yii 22.0.
            new ObsoleteProperty('yii\db\mysql\ColumnSchema', 'disableJsonSupport', false),
            new ObsoleteProperty('yii\db\pgsql\ColumnSchema', 'disableJsonSupport', false),
            new ObsoleteProperty('yii\db\pgsql\ColumnSchema', 'disableArraySupport', false),
            // Yii 22.0 returns array columns as PHP arrays, which Yii 2.0.x does only with `false`.
            new ObsoleteProperty('yii\db\pgsql\ColumnSchema', 'deserializeArrayColumnToArrayExpression', false),
        ],
    );

    // Constant removed with HHVM support, replaced with its Yii 2.0.x value.
    $rectorConfig->ruleWithConfiguration(
        InlineRemovedClassConstantRector::class,
        [new RemovedClassConstant('yii\base\ErrorException', 'E_HHVM_FATAL_ERROR', 16777217)],
    );
};
