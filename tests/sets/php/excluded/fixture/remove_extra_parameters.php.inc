<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\base\Component;

class ValueDescriber extends Component
{
    public function describe($value)
    {
        return (string) $value;
    }

    public function run(): string
    {
        return $this->describe(1, 'detail');
    }
}

final class DetailedValueDescriber extends ValueDescriber
{
    public function describe($value, $detail = null)
    {
        return $value . ',' . $detail;
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\base\Component;

class ValueDescriber extends Component
{
    public function describe($value)
    {
        return (string) $value;
    }

    public function run(): string
    {
        return $this->describe(1);
    }
}

final class DetailedValueDescriber extends ValueDescriber
{
    public function describe($value, $detail = null)
    {
        return $value . ',' . $detail;
    }
}

?>
