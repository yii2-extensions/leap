<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2049\fixture;

use yii\console\Controller;

final class PromptController extends Controller
{
    public function select($prompt, $options = [])
    {
        $this->stdout("Choose wisely.\n");

        return parent::select($prompt, $options);
    }
}

final class Console extends \yii\helpers\Console
{
    public static function select($prompt, $options = [])
    {
        return parent::select($prompt, $options);
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2049\fixture;

use yii\console\Controller;

final class PromptController extends Controller
{
    public function select($prompt, $options = [], $default = null)
    {
        $this->stdout("Choose wisely.\n");

        return parent::select($prompt, $options, $default);
    }
}

final class Console extends \yii\helpers\Console
{
    public static function select($prompt, $options = [], $default = null)
    {
        return parent::select($prompt, $options, $default);
    }
}

?>
