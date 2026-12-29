<?php

namespace App\Command;

use App\Entity\User;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'app:user:demote', description: 'Remove a role from a user (default ROLE_ADMIN)')]
class DemoteUserCommand extends UserRoleCommand
{
    protected function changeRole(User $user, string $role): bool
    {
        if (!in_array($role, $user->getRoles(), true)) {
            return false;
        }
        $user->removeRole($role);
        return true;
    }
}
