<?php

declare(strict_types=1);

namespace leap\fixture\classes;

use yii\caching\XCache;
use yii\caching\{XCache as GroupCache, FileCache};
use yii\caching\{XCache as MixedCache, function cacheFunction};
use function strlen;
use const PHP_EOL;

class AppCache extends XCache implements \Countable, XCache
{
    public function count(): int
    {
        return 0;
    }
}

interface AppInterface extends \Countable, XCache {}

enum AppEnum: string implements XCache
{
    case A = 'a';
}

final class Plain extends FileCache {}

final class References
{
    public XCache $property;

    public ?XCache $nullable = null;

    public XCache|FileCache $union;

    public $untyped;

    public function run(XCache $cache, \Countable&XCache $intersection, object $object): XCache
    {
        $created = new XCache(['useApcu' => true]);
        $bare = new XCache();
        $legacy = new \yii\caching\XCache(['useApcu' => false]);
        $named = new XCache(config: ['useApcu' => true]);
        $other = new FileCache();
        $anonymous = new class extends XCache {};
        $dynamic = new $object();
        $check = $cache instanceof XCache;
        $dynamicCheck = $cache instanceof $object;

        try {
            $cache->flush();
        } catch (XCache|\RuntimeException $e) {
        }

        $arrow = static fn(XCache $item): ?XCache => $item;
        $closure = function (self $item, ?self $other): static {
            return $this;
        };
        $name = XCache::class;
        $constant = XCache::DEFAULT;
        $static = XCache::create();
        $property = XCache::$instance;
        $self = self::class;
        $objectName = $object::class;
        $string = 'yii\caching\XCache';
        $case = '\YII\caching\xcache';
        $items = [
            ['class' => 'yii\caching\XCache', 'useApcu' => true],
            ['class' => XCache::class],
            ['__class' => XCache::class],
            ['class' => XCache::class, '__class' => FileCache::class],
            ['yii\caching\XCache' => 1],
            ['other' => XCache::class],
        ];

        return $cache;
    }
}

function free(XCache $cache): void {}
