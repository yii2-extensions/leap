<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2014\fixture;

use yii\validators\IpValidator;

class SubnetValidator extends IpValidator
{
    public function maxPrefix(bool $ipv6): int
    {
        return $ipv6 ? static::IPV6_ADDRESS_LENGTH : self::IPV4_ADDRESS_LENGTH;
    }
}

final class IpValidatorConstantsToIpHelper
{
    public function lengths(IpValidator $validator): array
    {
        return [
            IpValidator::IPV4_ADDRESS_LENGTH,
            \yii\validators\IpValidator::IPV6_ADDRESS_LENGTH,
            $validator::IPV4_ADDRESS_LENGTH,
            SubnetValidator::IPV6_ADDRESS_LENGTH,
        ];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2014\fixture;

use yii\validators\IpValidator;

class SubnetValidator extends IpValidator
{
    public function maxPrefix(bool $ipv6): int
    {
        return $ipv6 ? \yii\helpers\IpHelper::IPV6_ADDRESS_LENGTH : \yii\helpers\IpHelper::IPV4_ADDRESS_LENGTH;
    }
}

final class IpValidatorConstantsToIpHelper
{
    public function lengths(IpValidator $validator): array
    {
        return [
            \yii\helpers\IpHelper::IPV4_ADDRESS_LENGTH,
            \yii\helpers\IpHelper::IPV6_ADDRESS_LENGTH,
            \yii\helpers\IpHelper::IPV4_ADDRESS_LENGTH,
            \yii\helpers\IpHelper::IPV6_ADDRESS_LENGTH,
        ];
    }
}

?>
