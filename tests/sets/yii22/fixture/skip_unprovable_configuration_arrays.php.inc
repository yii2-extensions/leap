<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\caching\ApcCache;
use yii\caching\FileCache;
use yii\db\Command;
use yii\db\Connection;

function enableApcu(): true
{
    return true;
}

final class CommandNames
{
    public const string COMMAND = Command::class;

    public static function provider(): self
    {
        return new self();
    }
}

final class UnprovableCacheConfig
{
    public function repeatedOption(): array
    {
        return ['class' => ApcCache::class, 'useApcu' => true, 'useApcu' => false];
    }

    public function repeatedClass(): array
    {
        return ['class' => ApcCache::class, 'class' => FileCache::class, 'useApcu' => true];
    }

    public function unpackedOverride(array $override): array
    {
        return ['class' => ApcCache::class, 'useApcu' => true, ...$override];
    }

    public function dynamicKey(string $key): array
    {
        return ['class' => ApcCache::class, 'useApcu' => true, $key => false];
    }

    public function sideEffect(): array
    {
        return ['class' => ApcCache::class, 'useApcu' => enableApcu()];
    }

    public function sideEffectInConstructor(): ApcCache
    {
        return new ApcCache(['useApcu' => enableApcu()]);
    }

    public function commandOfAnExpression(): array
    {
        return ['class' => Connection::class, 'commandClass' => CommandNames::provider()::COMMAND];
    }

    public function unpackedConnection(array $override): array
    {
        return ['class' => Connection::class, ...$override, 'commandClass' => Command::class];
    }
}

?>
