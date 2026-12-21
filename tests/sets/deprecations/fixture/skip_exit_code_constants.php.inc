<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\console\Controller;

final class RedeclaringExitCodeController extends Controller
{
    public const EXIT_CODE_ERROR = 2;

    public function actionIndex(): int
    {
        return self::EXIT_CODE_ERROR;
    }
}

final class UnrelatedExitCodes
{
    public const EXIT_CODE_NORMAL = 0;
}

final class SkipExitCodeConstants
{
    public function run(Controller $controller): array
    {
        return [
            UnrelatedExitCodes::EXIT_CODE_NORMAL,
            RedeclaringExitCodeController::EXIT_CODE_ERROR,
            $this->controller($controller)::EXIT_CODE_NORMAL,
            MissingController::EXIT_CODE_ERROR,
            Controller::class,
        ];
    }

    private function controller(Controller $controller): Controller
    {
        return $controller;
    }
}

?>
