<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\base\BaseObject;

final class CachedReport extends BaseObject
{
    protected $rows = [];

    public function __wakeup()
    {
        $this->rows = array_values($this->rows);
    }
}

?>
