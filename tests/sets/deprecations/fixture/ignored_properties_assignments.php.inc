<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\Security;
use yii\log\FileTarget;

final class IgnoredPropertiesAssignments
{
    private FileTarget $target;

    public function configure(Security $security, FileTarget $target): void
    {
        $security->passwordHashStrategy = 'crypt';
        $security->passwordHashCost = 13;
        $this->target = $target;
        $this->target->rotateByCopy = false;
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\Security;
use yii\log\FileTarget;

final class IgnoredPropertiesAssignments
{
    private FileTarget $target;

    public function configure(Security $security, FileTarget $target): void
    {
        $security->passwordHashCost = 13;
        $this->target = $target;
    }
}

?>
