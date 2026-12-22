<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

/**
 * Data provider for {@see ComposerMetadataTest} test cases.
 *
 * Provides contents of `vendor/composer/installed.php` that name no directory above the vendor path.
 */
final class ComposerMetadataProvider
{
    /**
     * @phpstan-return array<string, array{string}>
     */
    public static function unusableRoots(): array
    {
        return [
            'no array' => ['<?php return 5;'],
            'no root package' => ['<?php return [];'],
            'root package without a path' => ["<?php return ['root' => []];"],
            'path that is no string' => ["<?php return ['root' => ['install_path' => 5]];"],
            'path that does not exist' => ["<?php return ['root' => ['install_path' => __DIR__ . '/missing']];"],
            'path beside the vendor directory' => ["<?php return ['root' => ['install_path' => __DIR__]];"],
        ];
    }
}
