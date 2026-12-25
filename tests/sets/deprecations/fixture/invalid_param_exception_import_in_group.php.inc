<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\{InvalidConfigException, InvalidParamException};
use yii\base\{InvalidParamException as ParamException};

final class InvalidParamExceptionImportInGroup
{
    public function run(int $value): void
    {
        if ($value < 0) {
            throw new InvalidParamException('Negative value.');
        }

        if ($value === 0) {
            throw new ParamException('Zero value.');
        }

        throw new InvalidConfigException('Positive value.');
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\{InvalidConfigException};

final class InvalidParamExceptionImportInGroup
{
    public function run(int $value): void
    {
        if ($value < 0) {
            throw new \yii\base\InvalidArgumentException('Negative value.');
        }

        if ($value === 0) {
            throw new \yii\base\InvalidArgumentException('Zero value.');
        }

        throw new InvalidConfigException('Positive value.');
    }
}

?>
