<?php

declare(strict_types=1);

namespace leap\fixture\imports;

use yii\caching\{FileCache, XCache as GroupCache};
use yii\caching\{FileCache as MixedCache, function XCache as xcacheFunction};
use function yii\caching\{XCache};

final class Imports
{
    public function run((\Countable&GroupCache)|FileCache $cache): void {}
}
