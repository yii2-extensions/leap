<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\Security;
use yii\log\FileTarget;

final class CountedLogConfig
{
    private int $count = 0;

    public function increment(): array
    {
        return ['class' => FileTarget::class, 'rotateByCopy' => $this->count++];
    }

    public function compound(int $flags): array
    {
        return ['class' => FileTarget::class, 'rotateByCopy' => $flags |= 1];
    }

    public function nested(bool $copy): array
    {
        return ['class' => FileTarget::class, 'rotateByCopy' => [$copy = false][0]];
    }

    public function assignment(FileTarget $target): void
    {
        $target->rotateByCopy = $this->count++;
    }

    public function unpacked(array $override): array
    {
        return ['class' => FileTarget::class, ...$override, 'rotateByCopy' => false];
    }

    public function repeated(): array
    {
        return ['class' => FileTarget::class, 'rotateByCopy' => true, 'rotateByCopy' => false];
    }

    public function propertyRead(object $settings): array
    {
        return ['class' => FileTarget::class, 'rotateByCopy' => $settings->flags['rotate']];
    }

    public function dispatchedReceiver(object $registry): void
    {
        $registry->target->rotateByCopy = false;
    }

    public function repeatedDunderClass(): array
    {
        return ['class' => FileTarget::class, '__class' => Security::class, '__class' => Security::class, 'rotateByCopy' => false];
    }

    public function repeatedClassBesideDunderClass(): array
    {
        return ['class' => Security::class, 'class' => Security::class, '__class' => FileTarget::class, 'rotateByCopy' => false];
    }

    public function security(Security $peer, int $step): void
    {
        $peer->passwordHashStrategy = ++$step;
    }
}

?>
