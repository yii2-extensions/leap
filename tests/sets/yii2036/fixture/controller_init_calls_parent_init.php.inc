<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2036\fixture;

use Yii;
use yii\web\Controller;

final class PostController extends Controller
{
    public function init()
    {
        Yii::debug('Post controller created.');
        $this->layout = 'post';
    }
}

final class CommandInitController extends \yii\console\Controller
{
    public function init(): void
    {
    }
}

class SiteController extends Controller
{
}

final class PageController extends SiteController
{
    public function init()
    {
        $this->defaultAction = 'view';
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2036\fixture;

use Yii;
use yii\web\Controller;

final class PostController extends Controller
{
    public function init()
    {
        parent::init();
        Yii::debug('Post controller created.');
        $this->layout = 'post';
    }
}

final class CommandInitController extends \yii\console\Controller
{
    public function init(): void
    {
        parent::init();
    }
}

class SiteController extends Controller
{
}

final class PageController extends SiteController
{
    public function init()
    {
        parent::init();
        $this->defaultAction = 'view';
    }
}

?>
