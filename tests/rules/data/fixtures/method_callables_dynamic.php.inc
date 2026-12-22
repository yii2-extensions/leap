<?php

declare(strict_types=1);

namespace leap\fixture\method;

use yii\caching\FileCache;

final class DynamicCallables
{
    public function run(FileCache $cache, string $method): array
    {
        return [
            [$cache, $method],
            [$cache, 'mget'],
        ];
    }
}
