<?php

namespace App\Command;

use App\Entity\User;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'app:user:promote', description: 'Give a user a role (default ROLE_ADMIN)')]
class PromoteUserCommand extends UserRoleCommand
{
    protected function changeRole(User $user, string $role): bool
    {
        // getRoles() is the stored roles plus ROLE_USER, without the role hierarchy.
        if (in_array($role, $user->getRoles(), true)) {
            return false;
        }
        $user->addRole($role);
        return true;
    }
}
