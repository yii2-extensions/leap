<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2014\fixture;

use yii\validators\IpValidator;

final class LegacyLengthIpValidator extends IpValidator
{
    public const IPV4_ADDRESS_LENGTH = 32;

    public function maxPrefix(): int
    {
        return self::IPV4_ADDRESS_LENGTH;
    }
}

final class SkipIpValidatorConstants
{
    public function lengths(): array
    {
        return [LegacyLengthIpValidator::IPV4_ADDRESS_LENGTH, \yii\helpers\IpHelper::IPV6_ADDRESS_LENGTH];
    }
}

?>
