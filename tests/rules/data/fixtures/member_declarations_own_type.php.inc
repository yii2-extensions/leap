<?php

declare(strict_types=1);

namespace leap\fixture\declaration;

class DetectedType
{
    public function populate(): void {}
}

final class DetectedTypeChild extends DetectedType
{
    public function populate(): void {}
}
