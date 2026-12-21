<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

final class UnrelatedStaticTracer
{
    public static function trace(string $message, string $category = 'application'): void
    {
    }
}

final class UnrelatedTracer
{
    public function trace(string $message): void
    {
    }
}

final class SkipUnrelatedTrace
{
    public function run(UnrelatedTracer $tracer, string $message): void
    {
        UnrelatedStaticTracer::trace($message, __METHOD__);
        $tracer->trace($message);
    }
}

?>
