<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\captcha\Captcha;

class RefreshingCaptcha extends Captcha
{
    protected function getClientOptions()
    {
        return ['refreshUrl' => '/site/captcha'];
    }
}

final class StyledCaptcha extends RefreshingCaptcha
{
    final protected function getClientOptions()
    {
        return parent::getClientOptions();
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\captcha\Captcha;

class RefreshingCaptcha extends Captcha
{
    public function getClientOptions()
    {
        return ['refreshUrl' => '/site/captcha'];
    }
}

final class StyledCaptcha extends RefreshingCaptcha
{
    final public function getClientOptions()
    {
        return parent::getClientOptions();
    }
}

?>
