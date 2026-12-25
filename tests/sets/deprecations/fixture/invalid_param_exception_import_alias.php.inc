<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\InvalidParamException;
use yii\base\InvalidParamException as ParamException;
use yii\base\InvalidParamException as RenamedException;

final class InvalidParamExceptionImportAlias
{
    public function run(int $value): string
    {
        if ($value < 0) {
            throw new RenamedException('Negative value.');
        }

        if ($value === 0) {
            throw new InvalidParamException('Zero value.');
        }

        return $value === 1 ? \yii\base\InvalidParamException::class : paramexception::class;
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\InvalidParamException as ParamException;

final class InvalidParamExceptionImportAlias
{
    public function run(int $value): string
    {
        if ($value < 0) {
            throw new \yii\base\InvalidArgumentException('Negative value.');
        }

        if ($value === 0) {
            throw new \yii\base\InvalidArgumentException('Zero value.');
        }

        return $value === 1 ? \yii\base\InvalidParamException::class : paramexception::class;
    }
}

?>
