<?php

declare(strict_types=1);

namespace leap\fixture\config;

use yii\base\BaseObject;
use yii\base\Model;
use yii\base\Security;
use yii\validators\ExistValidator;
use yii\validators\UniqueValidator;

class Probe extends BaseObject
{
    public $a;

    public $b;
}

final class OwnSecurity extends Security
{
    public $passwordHashStrategy;
}

final class AppUnique extends UniqueValidator {}

final class Config
{
    public function run(string $value): array
    {
        return [
            ['class' => Security::class, 'passwordHashStrategy' => 'crypt'],
            ['class' => 'yii\base\Security', 'passwordHashStrategy' => $value],
            ['class' => OwnSecurity::class, 'passwordHashStrategy' => 'crypt'],
            ['class' => Security::class],
            ['class' => Security::class, '__class' => Security::class, 'passwordHashStrategy' => 'crypt'],
            ['class' => 'app\Missing', 'passwordHashStrategy' => 'crypt'],
            ['class' => $value, 'passwordHashStrategy' => 'crypt'],
            new Security(['passwordHashStrategy' => 'crypt']),
            new Security(),
            'components' => [
                'security' => ['passwordHashStrategy' => 'crypt'],
                'other' => ['passwordHashStrategy' => 'crypt'],
            ],
            'modules' => ['security' => ['passwordHashStrategy' => 'crypt']],
            ['class' => 'yii\db\Connection', 'commandClass' => 'yii\db\Command'],
            ['class' => 'yii\db\Connection', 'commandClass' => '\yii\db\Command'],
            ['class' => 'yii\db\Connection', 'commandClass' => 'app\db\Command'],
            ['class' => UniqueValidator::class, 'targetAttribute' => ['a', 'b']],
            ['class' => UniqueValidator::class, 'targetAttribute' => ['a']],
            ['class' => UniqueValidator::class, 'targetAttribute' => ['a', 'b'], 'skipOnError' => false],
            ['class' => UniqueValidator::class, 'targetAttribute' => ['a', 'b'], 'skipOnError' => true],
            ['class' => UniqueValidator::class, 'targetAttribute' => ['a', 'b'], 'skipOnError' => $value],
            ['class' => UniqueValidator::class, 'targetAttribute' => 'a'],
            ['class' => Probe::class, 'a' => 1, 'b' => true],
            ['class' => Probe::class, 'a' => 1, 'b' => false],
            ['class' => Probe::class, 'a' => 1],
            new Probe(['a' => 1, 'b' => true]),
        ];
    }
}

final class Form extends Model
{
    public function rules(): array
    {
        return [
            [['a', 'b'], 'unique', 'targetAttribute' => ['a', 'b']],
            [['a', 'b'], UniqueValidator::class, 'targetAttribute' => ['a', 'b'], 'comboNotUnique' => 'Taken.'],
            [['a', 'b'], AppUnique::class, 'comboNotUnique' => 'Taken.'],
            [['a'], 'unique', 'comboNotUnique' => 'Taken.'],
            ['a', 'each', 'rule' => ['exist']],
            ['a', 'each', 'rule' => ['exist', 'targetClass' => self::class]],
            ['a', 'each', 'rule' => [ExistValidator::class]],
            ['a', 'each', 'rule' => 'exist'],
            ['a', 'each', 'rule' => []],
            ['a', 'each', 'rule' => ['validator' => 'exist']],
            ['a', 'each'],
            ['a', 'validateA'],
            ['a', 'unique'],
            ['attribute' => 'a', 'unique', 'targetAttribute' => ['a', 'b']],
            ['a'],
        ];
    }

    public function other(): array
    {
        return [['a', 'unique', 'targetAttribute' => ['a', 'b']]];
    }
}

final class NotModel
{
    public function rules(): array
    {
        return [['a', 'unique', 'targetAttribute' => ['a', 'b']]];
    }
}

final class MoreConfig
{
    public function run(): array
    {
        return [
            'class' => Security::class,
            'passwordHashStrategy' => 'crypt',
        ];
    }
}

final class UploadForm extends Model
{
    public function rules(): array
    {
        return [
            ['a', 'file', 'checkExtensionByMimeType' => true],
            ['a', 'image', 'checkExtensionByMimeType' => true],
            ['a', 'file', 'checkExtensionByMimeType' => true, 'extensions' => ['png']],
            ['a', 'file', 'checkExtensionByMimeType' => false],
            ['a', 'file'],
        ];
    }
}
