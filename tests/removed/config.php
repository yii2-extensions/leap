<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Renaming\ValueObject\RenameClassAndConstFetch;
use yii\leap\config\IgnoredProperty;
use yii\leap\config\RemoveIgnoredPropertyRector;
use yii\leap\constant\ReplaceInheritedClassConstantRector;
use yii\leap\method\AliasMethodRename;
use yii\leap\method\RenameAliasMethodRector;
use yii\leap\tests\support\stub\StubComponent;

/**
 * Configures the deprecation rules for members that the stub class {@see StubComponent} no longer declares, as the
 * framework classes of Yii 22.0 no longer declare the deprecated members.
 */
return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->ruleWithConfiguration(
        RemoveIgnoredPropertyRector::class,
        [new IgnoredProperty(StubComponent::class, 'removedProperty')],
    );

    $rectorConfig->ruleWithConfiguration(
        ReplaceInheritedClassConstantRector::class,
        [new RenameClassAndConstFetch(StubComponent::class, 'REMOVED_CONSTANT', StubComponent::class, 'KEPT_CONSTANT')],
    );

    $rectorConfig->ruleWithConfiguration(
        RenameAliasMethodRector::class,
        [new AliasMethodRename(StubComponent::class, StubComponent::class, 'removedMethod', 'keptMethod')],
    );
};
