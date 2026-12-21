<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\captcha\Captcha;
use yii\widgets\ActiveForm;

final class PublicCaptcha extends Captcha
{
    public function getClientOptions()
    {
        return [];
    }

    protected function getRefreshUrl()
    {
        return '/site/captcha';
    }
}

final class ClientActiveForm extends ActiveForm
{
    protected function getClientOptions()
    {
        return [];
    }
}

final class StandaloneClientOptions
{
    protected function getClientOptions()
    {
        return [];
    }
}

?>
