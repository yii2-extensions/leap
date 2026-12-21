<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\Security;
use yii\log\FileTarget;

class ApplicationFileTarget extends FileTarget
{
}

final class IgnoredPropertyConfigClasses
{
    public const SECURITY = 'yii\base\Security';
}

final class SelfConfiguredSecurity extends Security
{
    public static function config(): array
    {
        return ['class' => static::class, 'passwordHashStrategy' => 'crypt'];
    }
}

final class IgnoredPropertiesInClassConfigs
{
    public function config(): array
    {
        return [
            'components' => [
                'security' => [
                    'class' => 'yii\base\Security',
                    'passwordHashStrategy' => 'crypt',
                    'passwordHashCost' => 13,
                ],
                'log' => [
                    'targets' => [
                        ['class' => FileTarget::class, 'rotateByCopy' => false, 'levels' => ['error']],
                        ['__class' => '\yii\log\FileTarget', 'rotateByCopy' => true],
                        ['class' => ApplicationFileTarget::class, 'rotateByCopy' => false],
                    ],
                ],
            ],
        ];
    }

    public function create(): array
    {
        return [
            new Security(['passwordHashStrategy' => 'password_hash']),
            ['class' => IgnoredPropertyConfigClasses::SECURITY, 'passwordHashStrategy' => 'crypt'],
            new FileTarget(['logFile' => '@runtime/app.log', 'rotateByCopy' => false]),
        ];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\Security;
use yii\log\FileTarget;

class ApplicationFileTarget extends FileTarget
{
}

final class IgnoredPropertyConfigClasses
{
    public const SECURITY = 'yii\base\Security';
}

final class SelfConfiguredSecurity extends Security
{
    public static function config(): array
    {
        return ['class' => static::class];
    }
}

final class IgnoredPropertiesInClassConfigs
{
    public function config(): array
    {
        return [
            'components' => [
                'security' => [
                    'class' => 'yii\base\Security',
                    'passwordHashCost' => 13,
                ],
                'log' => [
                    'targets' => [
                        ['class' => FileTarget::class, 'levels' => ['error']],
                        ['__class' => '\yii\log\FileTarget'],
                        ['class' => ApplicationFileTarget::class],
                    ],
                ],
            ],
        ];
    }

    public function create(): array
    {
        return [
            new Security([]),
            ['class' => IgnoredPropertyConfigClasses::SECURITY],
            new FileTarget(['logFile' => '@runtime/app.log']),
        ];
    }
}

?>
