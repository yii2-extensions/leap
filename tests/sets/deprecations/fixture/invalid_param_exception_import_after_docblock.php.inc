<?php

/** @var InvalidParamException $single */
use yii\base\InvalidParamException;
/** @var ParamException $aliased */
use yii\base\InvalidParamException as ParamException;
/** @var GroupedException $grouped */
use yii\base\{InvalidConfigException, InvalidParamException as GroupedException};
/** @var int $value */
use yii\base\InvalidParamException as Failure;

if ($value < 0) {
    throw new InvalidParamException('Negative value.');
}

if ($value === 0) {
    throw new ParamException('Zero value.');
}

if ($value === 1) {
    throw new GroupedException('One.');
}

if ($value === 2) {
    throw new Failure('Two.');
}

throw new InvalidConfigException('Positive value.');

?>
-----
<?php

/** @var InvalidParamException $single */
use yii\base\InvalidParamException;
/** @var ParamException $aliased */
use yii\base\InvalidParamException as ParamException;
/** @var GroupedException $grouped */
use yii\base\{InvalidConfigException, InvalidParamException as GroupedException};
/** @var int $value */


if ($value < 0) {
    throw new \yii\base\InvalidArgumentException('Negative value.');
}

if ($value === 0) {
    throw new \yii\base\InvalidArgumentException('Zero value.');
}

if ($value === 1) {
    throw new \yii\base\InvalidArgumentException('One.');
}

if ($value === 2) {
    throw new \yii\base\InvalidArgumentException('Two.');
}

throw new InvalidConfigException('Positive value.');

?>
