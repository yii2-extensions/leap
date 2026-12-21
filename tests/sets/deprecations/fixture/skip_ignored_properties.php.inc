<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\Security;
use yii\log\DbTarget;
use yii\log\FileTarget;

class RedeclaringFileTarget extends FileTarget
{
    public $rotateByCopy = true;
}

final class SkipIgnoredProperties
{
    public function config(object $definition, array $config): array
    {
        return [
            'security' => ['passwordHashStrategy' => 'crypt'],
            ['class' => DbTarget::class, 'rotateByCopy' => false],
            ['class' => FileTarget::class, '__class' => DbTarget::class, 'rotateByCopy' => false],
            ['class' => RedeclaringFileTarget::class, 'rotateByCopy' => false],
            ['class' => FileTarget::class, 'rotateByCopy' => $this->decide()],
            ['class' => $definition::class, 'rotateByCopy' => false],
            ['class' => 'yii\leap\tests\sets\deprecations\fixture\MissingTarget', 'rotateByCopy' => false],
            new Security($config),
            new Security(),
            new DbTarget(['rotateByCopy' => false]),
        ];
    }

    public function configure(Security $security, object $untyped): void
    {
        $security->passwordHashStrategy = $this->strategy();
        $this->security()->passwordHashStrategy = 'crypt';
        $untyped->passwordHashStrategy = 'crypt';
        $security->passwordHashStrategy .= '';
        $security->generateRandomKey();
    }

    private function decide(): bool
    {
        return false;
    }

    private function security(): Security
    {
        return new Security();
    }

    private function strategy(): string
    {
        return 'crypt';
    }
}

?>
