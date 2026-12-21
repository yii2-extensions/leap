<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\base\BaseObject;

final class DsnHolder extends BaseObject
{
    private $_dsn;

    public function __construct($dsn, $config = [])
    {
        parent::__construct($config);

        $this->_dsn = $dsn;
    }

    public function getDsn()
    {
        return $this->_dsn;
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\base\BaseObject;

final class DsnHolder extends BaseObject
{
    public function __construct(private $_dsn, $config = [])
    {
        parent::__construct($config);
    }

    public function getDsn()
    {
        return $this->_dsn;
    }
}

?>
