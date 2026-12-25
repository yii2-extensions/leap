<?php

/* @var $value int */

use yii\base\InvalidParamException;
use yii\helpers\Html;

if ($value < 0) {
    throw new InvalidParamException('Negative value.');
}

echo Html::encode((string) $value);

?>
-----
<?php

/* @var $value int */


use yii\helpers\Html;

if ($value < 0) {
    throw new \yii\base\InvalidArgumentException('Negative value.');
}

echo Html::encode((string) $value);

?>
