<?php

declare(strict_types=1);

namespace yii\leap\method;

/**
 * Describes a deprecated alias method that {@see RenameAliasMethodRector} replaces with the method it delegates to.
 */
final readonly class AliasMethodRename
{
    /**
     * @param string $receiverType Class or interface that every renamed receiver must be an instance of.
     * @param string $declaringClass Class that declares the alias; a receiver whose class declares the alias itself
     * is left unchanged.
     * @param string $oldMethod Deprecated alias method.
     * @param string $newMethod Method that the alias delegates to with the same arguments.
     */
    public function __construct(
        public string $receiverType,
        public string $declaringClass,
        public string $oldMethod,
        public string $newMethod,
    ) {}
}
