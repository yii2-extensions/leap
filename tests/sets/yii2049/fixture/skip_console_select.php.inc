<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2049\fixture;

use yii\console\Controller;

final class UpgradedPromptController extends Controller
{
    public function select($prompt, $options = [], $default = null)
    {
        return parent::select($prompt, $options, $default);
    }
}

final class DefaultChoiceController extends Controller
{
    public function select($prompt, $options = [])
    {
        $default = array_key_first($options);

        return parent::select($prompt, $options) ?? $default;
    }
}

final class StandaloneSelect
{
    public function select($prompt, $options = [])
    {
        return $prompt;
    }
}

?>
