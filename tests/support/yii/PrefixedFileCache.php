<?php

declare(strict_types=1);

namespace yii\leap\tests\support\yii;

use yii\caching\FileCache;

/**
 * Declares other defaults than {@see FileCache}, so the tests see that the class defaults of a definition are read.
 */
final class PrefixedFileCache extends FileCache
{
    public $directoryLevel = 2;

    public $keyPrefix = 'stub';
}
