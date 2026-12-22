<?php

declare(strict_types=1);

namespace yii\leap\tests\setup;

use PHPUnit\Framework\TestCase;
use yii\leap\setup\SourceFile;

/**
 * Unit tests for {@see SourceFile}.
 */
final class SourceFileTest extends TestCase
{
    public function testDeclarationsOfEveryKind(): void
    {
        $file = SourceFile::parse(
            <<<'PHP'
            <?php
            namespace app\models;
            /** class Documented extends Nothing */
            final class /* note */ User /* note */ extends Base {}
            interface Marker {}
            trait Named {}
            enum Status: string {}
            $anonymous = new class extends Base {};
            $name = User::class;
            PHP,
        );

        self::assertSame(
            ['app\models\User' => true, 'app\models\Marker' => false, 'app\models\Named' => false, 'app\models\Status' => false],
            $file->classes,
            'Fully qualified names, with the extends clause.',
        );
    }

    public function testGroupImportsWithTheirPrefix(): void
    {
        $file = SourceFile::parse(
            <<<'PHP'
            <?php
            use yii\{BaseYii, web\View as Page, helpers\Html};
            use \yii\widgets\{
                Pjax,
                MaskedInput as Mask, // the alias is not a name
                function run,
            };
            use other\Name;
            foo(Local, Other);
            PHP,
        );

        self::assertSame(
            [
                'yii\BaseYii',
                'yii\web\View',
                'yii\helpers\Html',
                'yii\widgets',
                'yii\widgets\Pjax',
                'yii\widgets\MaskedInput',
                'other\Name',
            ],
            $file->names,
            'The prefix ends with the group.',
        );
    }

    public function testNamespacesOfOneSegmentBlocksAndTheGlobalNamespace(): void
    {
        self::assertSame(['Yii' => false], SourceFile::parse('<?php class Yii {}')->classes, 'Global class.');
        self::assertSame([], SourceFile::parse('<?php class')->classes, 'Truncated code.');
        self::assertSame(['Truncated' => false], SourceFile::parse('<?php class Truncated')->classes, 'Truncated class.');
        self::assertSame([], SourceFile::parse('<?php namespace')->classes, 'Truncated namespace.');
        self::assertSame(
            ['app\A' => false, 'B' => false],
            SourceFile::parse('<?php namespace app { class A {} } namespace { class B {} }')->classes,
            'A block without a name is the global namespace.',
        );
    }

    public function testQualifiedNamesWithoutTheLeadingBackslash(): void
    {
        $file = SourceFile::parse("<?php\nuse yii\\web\\YiiAsset;\n// yii\\web\\View\n\\yii\\widgets\\Pjax::begin(); Local::x(); 'yii\\web\\User';");

        self::assertSame(['yii\web\YiiAsset', 'yii\widgets\Pjax'], $file->names, 'Comments and strings are not names.');
    }
}
