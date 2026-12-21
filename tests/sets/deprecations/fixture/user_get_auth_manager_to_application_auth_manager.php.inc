<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\web\User;

class ApplicationUser extends User
{
    public function canManage(): bool
    {
        return $this->getAuthManager() !== null;
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\web\User;

class ApplicationUser extends User
{
    public function canManage(): bool
    {
        return \Yii::$app->getAuthManager() !== null;
    }
}

?>
