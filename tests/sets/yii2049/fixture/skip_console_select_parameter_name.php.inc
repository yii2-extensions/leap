<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2049\fixture;

use yii\console\Controller;

final class RenamedSelectController extends Controller
{
    public function select($default, $options = [])
    {
        return 'fixed';
    }
}

?>
