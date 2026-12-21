<?php

declare(strict_types=1);

namespace leap\fixture\declaration;

use yii\base\NotSupportedException;
use yii\base\Security;
use yii\web\IdentityInterface;

class AppSecurity extends Security
{
    protected function generateSalt($cost = 13)
    {
        return '';
    }
}

final class CaseSecurity extends AppSecurity
{
    protected function GenerateSalt($cost = 13)
    {
        return '';
    }
}

final class Unrelated
{
    public $request;

    public function generateSalt(): string
    {
        return '';
    }
}

class AppQuery extends \yii\db\ActiveQuery
{
    public function createModels($rows)
    {
        return [];
    }

    public function populate($rows, $extra = null)
    {
        return [];
    }
}

final class DbQuery extends \yii\db\Query
{
    public function populate($rows, $db = null)
    {
        return [];
    }
}

final class OwnTraitUser
{
    use \yii\db\ActiveQueryTrait;

    public function createModels($rows)
    {
        return [];
    }
}

abstract class ThrowingIdentity implements IdentityInterface
{
    public function getAuthKey()
    {
        throw new NotSupportedException('No auth key.');
    }
}

abstract class ReturningIdentity implements IdentityInterface
{
    public function getAuthKey()
    {
        return 'key';
    }
}

abstract class LateThrowingIdentity implements IdentityInterface
{
    public function getAuthKey()
    {
        $message = 'No auth key.';

        throw new NotSupportedException($message);
    }
}

abstract class AbstractIdentity implements IdentityInterface
{
    abstract public function getAuthKey();
}

interface ExtendedIdentity extends IdentityInterface
{
    public function getAuthKey();
}

final class PostController extends \yii\web\Controller
{
    public $request = 'request';

    public function init()
    {
        $this->layout = 'post';
    }
}

final class RestController extends \yii\rest\ActiveController
{
    public function init()
    {
        $this->modelClass = 'app\models\Post';
    }
}

final class CallingController extends \yii\web\Controller
{
    public function init()
    {
        parent::init();
    }
}

final class StaticInitController extends \yii\web\Controller
{
    public function init()
    {
        CallingController::init();
    }
}

final class PromotedController extends \yii\web\Controller
{
    public function __construct($id, $module, public $request = null, $config = [])
    {
        parent::__construct($id, $module, $config);
    }
}

class AppMigration extends \m140506_102106_rbac_init
{
    protected function isMSSQL()
    {
        return false;
    }

    protected function buildFkClause($delete = '', $update = '')
    {
        return '';
    }
}

class TypedMigration extends \m140506_102106_rbac_init
{
    protected function isMSSQL(): bool
    {
        return false;
    }

    protected function buildFkClause($delete = '', $update = '', $mssqlCascadeAllowed = true): string
    {
        return '';
    }
}

class ShortMigration extends \m140506_102106_rbac_init
{
    protected function buildFkClause($delete = ''): string
    {
        return '';
    }
}

class AppCaptcha extends \yii\captcha\Captcha
{
    protected function getClientOptions()
    {
        return [];
    }
}

class PublicCaptcha extends \yii\captcha\Captcha
{
    public function getClientOptions()
    {
        return [];
    }
}

final class AppView extends \yii\web\View
{
    protected $isPageEnded = false;
}

interface IdentifiedInterface extends IdentityInterface
{
    public function getId();
}

final class ParameterController extends \yii\web\Controller
{
    public function __construct($id, $module, $request = null, $config = [])
    {
        parent::__construct($id, $module, $config);
    }
}

final class InitPromotedController extends \yii\web\Controller
{
    public function init()
    {
        $this->layout = 'promoted';
    }

    public function __construct($id, $module, public $request = null, $config = [])
    {
        parent::__construct($id, $module, $config);
    }
}

final class LateController extends \yii\web\Controller
{
    public function init()
    {
        $this->layout = 'late';
    }

    public $request;
}

abstract class ReturnThrowingIdentity implements IdentityInterface
{
    public function getAuthKey()
    {
        return throw new NotSupportedException('No auth key.');
    }
}

abstract class ThrowThenReturnIdentity implements IdentityInterface
{
    public function getAuthKey()
    {
        throw new NotSupportedException('No auth key.');

        return 'key';
    }
}

final class SingleQuery extends \yii\db\Query
{
    public function populate($rows)
    {
        return [];
    }
}

final class MethodInitController extends \yii\web\Controller
{
    public function init()
    {
        $this->view->init();
    }
}

final class UpperInitController extends \yii\web\Controller
{
    public function init()
    {
        PARENT::INIT();
    }
}

final class VariadicMigration extends \m140506_102106_rbac_init
{
    protected function buildFkClause(...$arguments): string
    {
        return '';
    }

    protected function isMSSQL(...$arguments)
    {
        return false;
    }
}

final class ShortVariadicMigration extends \m140506_102106_rbac_init
{
    protected function buildFkClause($delete = '', ...$arguments): string
    {
        return '';
    }
}

final class EmptyParametersMigration extends \m140506_102106_rbac_init
{
    protected function buildFkClause(): string
    {
        return '';
    }
}

