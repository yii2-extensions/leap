<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\{InvalidConfigException, InvalidParamException};
use yii\base\InvalidParamException as ParamException;
use yii\base\InvalidParamException as DocumentedException;

final class InvalidParamExceptionImports
{
    /**
     * @throws DocumentedException if the callback fails.
     */
    public function run(callable $callback): string
    {
        try {
            $callback();
        } catch (InvalidParamException $exception) {
            return $exception instanceof ParamException ? 'invalid' : 'none';
        } catch (InvalidConfigException $exception) {
            return 'configuration';
        }

        try {
            $callback();
        } catch (DocumentedException $exception) {
            return 'documented';
        }

        return 'none';
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\{InvalidConfigException};
use yii\base\InvalidParamException as DocumentedException;

final class InvalidParamExceptionImports
{
    /**
     * @throws DocumentedException if the callback fails.
     */
    public function run(callable $callback): string
    {
        try {
            $callback();
        } catch (\yii\base\InvalidArgumentException $exception) {
            return $exception instanceof \yii\base\InvalidArgumentException ? 'invalid' : 'none';
        } catch (InvalidConfigException $exception) {
            return 'configuration';
        }

        try {
            $callback();
        } catch (\yii\base\InvalidArgumentException $exception) {
            return 'documented';
        }

        return 'none';
    }
}

?>
