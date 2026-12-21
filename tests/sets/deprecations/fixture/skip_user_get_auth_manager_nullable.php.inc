<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\web\User;

final class PeerUser extends User
{
    public function peerManager(self|null $peer): mixed
    {
        return $peer->getAuthManager();
    }
}

?>
