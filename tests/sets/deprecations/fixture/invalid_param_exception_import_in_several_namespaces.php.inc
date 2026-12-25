<?php

namespace yii\leap\tests\sets\deprecations\fixture\first {
    use yii\base\InvalidParamException;

    function fail(): void
    {
        throw new InvalidParamException('First.');
    }
}

namespace yii\leap\tests\sets\deprecations\fixture\second {
    use yii\base\InvalidParamException;

    function fail(): string
    {
        return InvalidParamException::class;
    }
}

namespace yii\leap\tests\sets\deprecations\fixture\third {
    use yii\base\InvalidParamException;

    function fail(): void
    {
        throw new InvalidParamException('Third.');
    }
}

?>
-----
<?php

namespace yii\leap\tests\sets\deprecations\fixture\first {
    function fail(): void
    {
        throw new \yii\base\InvalidArgumentException('First.');
    }
}

namespace yii\leap\tests\sets\deprecations\fixture\second {
    use yii\base\InvalidParamException;

    function fail(): string
    {
        return InvalidParamException::class;
    }
}

namespace yii\leap\tests\sets\deprecations\fixture\third {
    function fail(): void
    {
        throw new \yii\base\InvalidArgumentException('Third.');
    }
}

?>
