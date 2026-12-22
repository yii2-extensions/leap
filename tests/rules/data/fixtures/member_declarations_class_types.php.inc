<?php

declare(strict_types=1);

namespace leap\fixture\declaration;

final class ClassTypedMigration extends \m140506_102106_rbac_init
{
    protected function isOracle(): \Countable
    {
        return new \ArrayObject();
    }
}
