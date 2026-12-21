<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2036\fixture;

use yii\base\Component;
use yii\rest\ActiveController;
use yii\web\Controller;

final class LateParentInitController extends Controller
{
    public function init()
    {
        $this->layout = 'late';
        parent::init();
    }
}

class LayoutController extends Controller
{
    public function init()
    {
        parent::init();
        $this->layout = 'main';
    }
}

final class ArticleController extends LayoutController
{
    public function init()
    {
        $this->defaultAction = 'list';
    }
}

final class PostApiController extends ActiveController
{
    public function init()
    {
        $this->modelClass = 'app\models\Post';
    }
}

final class InitComponent extends Component
{
    public function init()
    {
    }
}

final class StandaloneInit
{
    public function init()
    {
    }
}

?>
