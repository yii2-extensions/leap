<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use RuntimeException;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;

class GuardedController extends Controller
{
    protected function denyAccess()
    {
        throw new ForbiddenHttpException('Access denied.');
    }
}

final class FinalGuardedController extends Controller
{
    protected function denyAccess()
    {
        throw new ForbiddenHttpException('Access denied.');
    }
}

final class Failure
{
    public function raise()
    {
        throw new RuntimeException('Failure.');
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use RuntimeException;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;

class GuardedController extends Controller
{
    protected function denyAccess()
    {
        throw new ForbiddenHttpException('Access denied.');
    }
}

final class FinalGuardedController extends Controller
{
    protected function denyAccess(): never
    {
        throw new ForbiddenHttpException('Access denied.');
    }
}

final class Failure
{
    public function raise(): never
    {
        throw new RuntimeException('Failure.');
    }
}

?>
