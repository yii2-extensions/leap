<?php

declare(strict_types=1);

namespace yii\leap\tests\console;

/**
 * Data provider for {@see CommandLineTest} test cases.
 *
 * Provides the arguments of `leap check` with their outcome, and arguments that are usage errors.
 */
final class CommandLineProvider
{
    /**
     * @phpstan-return array<string, array{list<string>, int, string, list<bool|string>, string}>
     */
    public static function checks(): array
    {
        return [
            'defaults' => [['check', '2.0.56'], 0, 'Yii 2.0.56 to 2.0.56:', ['dev', true, true], '[]'],
            'options of the action' => [
                ['check', '22.0', '--format=json', '--sessionTable=web'],
                0,
                '"subject": "web",',
                ['dev', true, true],
                '[]',
            ],
            'option value that looks like an option of the command' => [
                ['check', '22.0', '--sessionTable=--env=prod'],
                0,
                ' --env=prod: skipped',
                ['dev', true, true],
                '[]',
            ],
            'options of the command' => [
                ['check', '--config=other/main.php', '--env=test', '2.0.56'],
                0,
                'Yii 2.0.56 to 2.0.56:',
                ['test', true, false],
                '[]',
            ],
            'invalid target' => [['check', '3.0'], 64, '', ['dev', true, true], '[]'],
        ];
    }

    /**
     * @phpstan-return array<string, array{list<string>, string}>
     */
    public static function usageErrors(): array
    {
        return [
            'no command' => [[], 'Expected a command: init or check.'],
            'unknown command' => [['go'], "Unknown command 'go': expected init or check."],
            'init without target' => [['init'], 'Expected one target Yii version, such as: leap init 22.0'],
            'init with two targets' => [['init', '2.0.56', '22.0'], 'Expected one target Yii version, such as: leap init 22.0'],
            'init with an unknown option' => [['init', '22.0', '--force'], "Unknown option '--force' of init: expected --overwrite."],
            'init with an unknown target' => [['init', '3.0'], 'Expected a Yii 2.0.x or Yii 22.x version, got "3.0".'],
            'check with a configuration that does not exist' => [
                ['check', '22.0', '--config=other.php'],
                "The console configuration 'other.php' does not exist; name it with --config=<file>.",
            ],
            'check with the default configuration named' => [
                ['check', '22.0', '--config=config/console.php'],
                "The console configuration 'config/console.php' does not exist; name it with --config=<file>.",
            ],
            'check with a configuration that is not an array' => [
                ['check', '22.0', '--config=five.php'],
                "The console configuration 'five.php' does not return an array.",
            ],
        ];
    }
}
