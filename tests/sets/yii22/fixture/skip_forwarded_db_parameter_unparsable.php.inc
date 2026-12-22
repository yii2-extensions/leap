<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\db\Query;

final class LegacySyntaxQuery extends Query
{
    public function populate($rows)
    {
        return parent::populate([$rows{0}]);
    }
}

?>
