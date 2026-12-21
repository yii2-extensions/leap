<?php

declare(strict_types=1);

namespace yii\leap\tests\support\yii;

use yii\leap\console\LeapController;

/**
 * Captures what {@see LeapController} writes, because the console controller writes to the `STDOUT` and `STDERR`
 * streams directly.
 */
final class BufferedLeapController extends LeapController
{
    public string $error = '';

    public string $output = '';

    /**
     * @return int
     */
    public function stderr($string)
    {
        $this->error .= $string;

        return 0;
    }

    /**
     * @return int
     */
    public function stdout($string)
    {
        $this->output .= $string;

        return 0;
    }
}
