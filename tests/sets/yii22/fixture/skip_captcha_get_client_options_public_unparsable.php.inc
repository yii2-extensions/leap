<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\captcha\Captcha;

final class LegacySyntaxCaptcha extends Captcha
{
    protected function getClientOptions()
    {
        return [$this->template{0}];
    }
}

?>
