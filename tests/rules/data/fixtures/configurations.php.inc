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

final class ShapedConfig
{
    /**
     * @param array{a: string, b?: string} $optionalShape
     * @param array{a: string, b: string} $requiredShape
     */
    public function run(array $optionalShape, array $requiredShape, array $override, string $key, $flag): array
    {
        $commandClass = \yii\db\Command::class;

        return [
            ['class' => UniqueValidator::class, 'targetAttribute' => $optionalShape],
            ['class' => UniqueValidator::class, 'targetAttribute' => $requiredShape],
            ['class' => UniqueValidator::class, 'targetAttribute' => ['a', 'b'], 'skipOnError' => false, 'skipOnError' => true],
            ['class' => UniqueValidator::class, 'targetAttribute' => ['a', 'b'], ...$override],
            ['class' => UniqueValidator::class, 'targetAttribute' => ['a', 'b'], $key => 1],
            ['class' => Security::class, 'passwordHashStrategy' => $flag = 'crypt'],
            ['class' => Security::class, 'passwordHashStrategy' => 'crypt', 'passwordHashStrategy' => 'password_hash'],
            ['class' => 'yii\db\Connection', 'commandClass' => $commandClass],
            ['class' => 'yii\db\Connection', 'commandClass' => \yii\db\Command::class],
        ];
    }
}

final class ShapedForm extends Model
{
    public function rules(): array
    {
        return [
            ['a', 'file', 'checkExtensionByMimeType' => true, 'extensions' => 'png'],
            ['a', 'file', 'checkExtensionByMimeType' => true, 'extensions' => []],
            ['a', 'file', 'checkExtensionByMimeType' => true, 'extensions' => null],
            ['a', 'file', 'checkExtensionByMimeType' => true, 'extensions' => ''],
            ['a', 'file', 'checkExtensionByMimeType' => true, 'extensions' => $this->extensions()],
            ['a', 'file', 'checkExtensionByMimeType' => true, 'extensions' => [], 'extensions' => 'png'],
            ['a', 'file', 'checkExtensionByMimeType' => true, ...$this->extensions()],
            ['a', 'each', 'rule' => ['exist', ...['targetClass' => self::class]]],
            ['a', 'each', 'rule' => ['exist', $this->key() => self::class]],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => 'Taken.', 'targetAttribute' => $this->extensions()],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => $this->key(), 'targetAttribute' => ['a', 'b']],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => 'Taken.', 'message' => null],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => 'Taken.', 'message' => 'Used.'],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => 'Taken.', 'message' => 'Used.', 'message' => null],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => 'Taken.', 'targetAttribute' => 'a'],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => 'Taken.', 'targetAttribute' => ['a' => 'x', 'a' => 'y']],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => 'Taken.', 'targetAttribute' => ['a'], 'targetAttribute' => 'b'],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => $this->key(), 'targetAttribute' => 'a'],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => $this->key(), 'targetAttribute' => ['a']],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => $this->key()],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => $this->key(), 'message' => 'Used.'],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => 'Taken.', 'targetAttribute' => ['a']],
            [['a', 'b'], UniqueValidator::class, 'comboNotUnique' => 'Taken.'],
        ];
    }

    private function extensions(): array
    {
        return [];
    }

    private function key(): string
    {
        return 'targetClass';
    }
}

final class UnionForm extends Model
{
    public function rules(): array
    {
        $empty = $this->flag() ? null : '';
        $emptyOrList = $this->flag() ? [] : null;
        $maybe = $this->flag() ? null : 'png';

        return [
            ['a', 'file', 'checkExtensionByMimeType' => true, 'extensions' => $empty],
            ['a', 'file', 'checkExtensionByMimeType' => true, 'extensions' => $emptyOrList],
            ['a', 'file', 'checkExtensionByMimeType' => true, 'extensions' => $maybe],
            ['a', 'file', 'checkExtensionByMimeType' => true, 'extensions' => ['png']],
        ];
    }

    private function flag(): bool
    {
        return true;
    }
}

