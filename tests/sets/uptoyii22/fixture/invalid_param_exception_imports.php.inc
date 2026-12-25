<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\uptoyii22\fixture;

use Yii;
use yii\base\InvalidParamException;
use yii\web\Controller;

final class InvalidParamExceptionImports extends Controller
{
    public function actionIndex(): string
    {
        try {
            return $this->render('index');
        } catch (InvalidParamException $exception) {
            throw new InvalidParamException(Yii::t('app', 'Invalid value.'), 0, $exception);
        }
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\uptoyii22\fixture;

use Yii;
use yii\web\Controller;

final class InvalidParamExceptionImports extends Controller
{
    public function actionIndex(): string
    {
        try {
            return $this->render('index');
        } catch (\yii\base\InvalidArgumentException $exception) {
            throw new \yii\base\InvalidArgumentException(Yii::t('app', 'Invalid value.'), 0, $exception);
        }
    }
}

?>
