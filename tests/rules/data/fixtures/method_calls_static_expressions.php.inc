<?php

declare(strict_types=1);

namespace leap\fixture\method;

use yii\caching\FileCache;

final class StaticExpressionCalls
{
    /**
     * @param class-string<\yii\BaseYii> $class
     */
    public function run(FileCache $cache, string $class, mixed $unknown): void
    {
        $cache::mget(['a']);
        $class::trace('message');
        $unknown::trace('message');
    }
}
