<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

/**
 * Lists the Composer and NPM packages of an application on Yii 22.0.
 *
 * Source, read on 2026-12-21: the Packagist metadata of the `yiisoft/yii2-*` packages, and the `package.json` files and
 * asset bundles of their 22.x branches. "Yii 22.0 package data" in `docs/testing.md` explains how to update the lists.
 */
final class Yii22Packages
{
    /**
     * NPM packages by name: version constraint, directory that the asset bundle publishes, and the classes whose use
     * needs it, where a trailing backslash stands for a namespace.
     *
     * @var array<string, array{constraint: string, path: string, classes: list<string>}>
     */
    public const array ASSETS = [
        'bootstrap' => [
            'constraint' => '^5.3.2',
            'path' => 'bootstrap/dist',
            'classes' => ['yii\bootstrap5\\'],
        ],
        'bootstrap-icons' => [
            'constraint' => '^1.10.5',
            'path' => 'bootstrap-icons/font',
            'classes' => ['yii\bootstrap5\BootstrapIconAsset'],
        ],
        'bootstrap3' => [
            'constraint' => 'npm:bootstrap@^3.4.1',
            'path' => 'bootstrap3/dist',
            'classes' => ['yii\bootstrap\\'],
        ],
        'bootstrap4' => [
            'constraint' => 'npm:bootstrap@^4.6.2',
            'path' => 'bootstrap4/dist',
            'classes' => ['yii\bootstrap4\\'],
        ],
        'components-jqueryui' => [
            'constraint' => '^1.12.1',
            'path' => 'components-jqueryui',
            'classes' => ['yii\jui\\'],
        ],
        'inputmask' => [
            'constraint' => '^5.0.8',
            'path' => 'inputmask/dist',
            'classes' => ['yii\widgets\MaskedInput', 'yii\widgets\MaskedInputAsset'],
        ],
        'jquery' => [
            'constraint' => '~3.6.4',
            'path' => 'jquery/dist',
            'classes' => [
                'yii\authclient\widgets\\',
                'yii\bootstrap\\',
                'yii\bootstrap4\\',
                'yii\captcha\CaptchaAsset',
                'yii\gii\Module',
                'yii\grid\GridViewAsset',
                'yii\jquery\Bootstrap',
                'yii\jui\\',
                'yii\validators\ValidationAsset',
                'yii\web\JqueryAsset',
                'yii\web\YiiAsset',
                'yii\widgets\ActiveFormAsset',
                'yii\widgets\MaskedInput',
                'yii\widgets\MaskedInputAsset',
                'yii\widgets\Pjax',
                'yii\widgets\PjaxAsset',
            ],
        ],
        'punycode' => [
            'constraint' => '^1.4.0',
            'path' => 'punycode',
            'classes' => ['yii\validators\PunycodeAsset'],
        ],
        'yii2-pjax' => [
            'constraint' => '^2.0.8',
            'path' => 'yii2-pjax',
            'classes' => ['yii\widgets\Pjax', 'yii\widgets\PjaxAsset'],
        ],
    ];

    /**
     * Extensions with a branch for Yii 22.0, and the constraint that installs it.
     *
     * @var array<string, string>
     */
    public const array COMPANIONS = [
        'yiisoft/yii2-authclient' => '22.x-dev',
        'yiisoft/yii2-bootstrap' => '22.x-dev',
        'yiisoft/yii2-bootstrap4' => '22.x-dev',
        'yiisoft/yii2-bootstrap5' => '22.x-dev',
        'yiisoft/yii2-debug' => '22.x-dev',
        'yiisoft/yii2-elasticsearch' => '22.x-dev',
        'yiisoft/yii2-faker' => '22.x-dev',
        'yiisoft/yii2-gii' => '22.x-dev',
        'yiisoft/yii2-httpclient' => '22.x-dev',
        'yiisoft/yii2-jui' => '22.x-dev',
        'yiisoft/yii2-mongodb' => '22.x-dev',
        'yiisoft/yii2-redis' => '22.x-dev',
        'yiisoft/yii2-sphinx' => '22.x-dev',
        'yiisoft/yii2-symfonymailer' => '22.x-dev',
        'yiisoft/yii2-twig' => '22.x-dev',
    ];

    /**
     * Constraint of `yiisoft/yii2-jquery`, which holds the client scripts that Yii 22.0 no longer ships.
     */
    public const string JQUERY = '^1.0@dev';
}
