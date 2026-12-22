<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

/**
 * Data provider for {@see PackageCheckTest} test cases.
 *
 * Provides the installed Yii version and the target with the constraint of the switch, `null` when none is needed.
 */
final class PackageCheckProvider
{
    /**
     * @phpstan-return array<string, array{string, string, string|null}>
     */
    public static function frameworkConstraints(): array
    {
        return [
            'supported starting point' => ['2.0.12', '2.0.13', '2.0.13'],
            'patch release' => ['2.0.14', '2.0.14.1', '2.0.14.1'],
            'later 2.0.x release' => ['2.0.50', '2.0.56', '2.0.56'],
            'branch of 2.0.x' => ['2.0.56', '2.0.x-dev', '2.0.x-dev'],
            'installed release' => ['2.0.56', '2.0.56', null],
            'release below the installed one' => ['22.0.x-dev', '2.0.56', null],
            'release of 22.0' => ['2.0.56', '22.0', '22.0.x-dev'],
            'later release of 22.x' => ['22.0.x-dev', '22.1', '22.1.x-dev'],
            'pre-release of 22.0' => ['2.0.56', '22.0.0-beta1', '22.0.0-beta1'],
            'installed branch of 22.0' => ['22.0.x-dev', '22.0', null],
            'fork' => ['dev-fork', '22.0', '22.0.x-dev'],
        ];
    }
}
