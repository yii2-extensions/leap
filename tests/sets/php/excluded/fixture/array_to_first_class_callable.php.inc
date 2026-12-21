<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\base\Behavior;
use yii\base\Component;
use yii\web\Application;

final class AuditBehavior extends Behavior
{
    public function watch(Component $application): void
    {
        $handler = [$this, 'beforeRequest'];

        $application->on(Application::EVENT_BEFORE_REQUEST, $handler);
        $application->off(Application::EVENT_BEFORE_REQUEST, [$this, 'beforeRequest']);
    }

    public function listeners(): array
    {
        return ['on beforeRequest' => [$this, 'beforeRequest']];
    }

    public function beforeRequest(): void
    {
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\base\Behavior;
use yii\base\Component;
use yii\web\Application;

final class AuditBehavior extends Behavior
{
    public function watch(Component $application): void
    {
        $handler = $this->beforeRequest(...);

        $application->on(Application::EVENT_BEFORE_REQUEST, $handler);
        $application->off(Application::EVENT_BEFORE_REQUEST, [$this, 'beforeRequest']);
    }

    public function listeners(): array
    {
        return ['on beforeRequest' => $this->beforeRequest(...)];
    }

    public function beforeRequest(): void
    {
    }
}

?>
