<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\console\Controller;

class ExitCodeController extends Controller
{
    public function actionIndex(bool $failed): int
    {
        if ($failed) {
            return static::EXIT_CODE_ERROR;
        }

        return self::EXIT_CODE_NORMAL;
    }

    public function actionCheck(): int
    {
        return $this::EXIT_CODE_ERROR;
    }
}

final class ChildExitCodeController extends ExitCodeController
{
    public function actionParent(): int
    {
        return parent::EXIT_CODE_NORMAL;
    }
}

final class ExitCodeConstantsToExitCode
{
    public function run(): array
    {
        return [Controller::EXIT_CODE_NORMAL, \yii\console\Controller::EXIT_CODE_ERROR, ExitCodeController::EXIT_CODE_ERROR];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\console\Controller;

class ExitCodeController extends Controller
{
    public function actionIndex(bool $failed): int
    {
        if ($failed) {
            return \yii\console\ExitCode::UNSPECIFIED_ERROR;
        }

        return \yii\console\ExitCode::OK;
    }

    public function actionCheck(): int
    {
        return \yii\console\ExitCode::UNSPECIFIED_ERROR;
    }
}

final class ChildExitCodeController extends ExitCodeController
{
    public function actionParent(): int
    {
        return \yii\console\ExitCode::OK;
    }
}

final class ExitCodeConstantsToExitCode
{
    public function run(): array
    {
        return [\yii\console\ExitCode::OK, \yii\console\ExitCode::UNSPECIFIED_ERROR, \yii\console\ExitCode::UNSPECIFIED_ERROR];
    }
}

?>
