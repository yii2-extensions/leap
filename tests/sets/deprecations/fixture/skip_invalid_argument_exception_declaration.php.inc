<?php

declare(strict_types=1);

namespace yii\base;

class InvalidArgumentException extends InvalidParamException
{
    public function getName()
    {
        return 'Invalid Argument';
    }
}

?>
