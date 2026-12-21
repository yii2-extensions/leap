<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\db\Connection;

final class ReportConnection extends Connection
{
    public $reportSchema;

    public function __sleep()
    {
        return ['dsn', 'reportSchema'];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\db\Connection;

final class ReportConnection extends Connection
{
    public $reportSchema;

    public function __serialize(): array
    {
        return ['dsn' => $this->dsn, 'reportSchema' => $this->reportSchema];
    }
}

?>
