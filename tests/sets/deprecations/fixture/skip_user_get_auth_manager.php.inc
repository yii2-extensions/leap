<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\web\User;

class OverridingAuthManagerUser extends User
{
    protected function getAuthManager()
    {
        return null;
    }

    public function canManage(): bool
    {
        return $this->getAuthManager() !== null;
    }
}

class PeerUser extends User
{
    public function peerHasManager(): bool
    {
        return $this->peer()->getAuthManager() !== null;
    }

    public function baseUserHasManager(User $user): bool
    {
        return $user->getAuthManager() !== null;
    }

    public function managerFactory(): \Closure
    {
        return $this->getAuthManager(...);
    }

    private function peer(): self
    {
        return new self();
    }
}

final class UnrelatedAuthManagerOwner
{
    public function getAuthManager(): object
    {
        return $this;
    }

    public function run(): object
    {
        return $this->getAuthManager();
    }
}

?>
