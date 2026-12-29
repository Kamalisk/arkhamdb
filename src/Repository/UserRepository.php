<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Security\User\UserLoaderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements UserLoaderInterface, PasswordUpgraderInterface
{
    public function __construct(
        ManagerRegistry $registry,
        #[Autowire('%env(bool:UPGRADE_PASSWORD_HASHES)%')]
        private bool $upgradePasswordHashes = false,
    ) {
        parent::__construct($registry, User::class);
    }

    public function findOneByUsername(string $username): ?User
    {
        return $this->findOneBy(['usernameCanonical' => User::canonicalize($username)]);
    }

    public function findOneByEmail(string $email): ?User
    {
        return $this->findOneBy(['emailCanonical' => User::canonicalize($email)]);
    }

    /**
     * Login accepts a username or an email address, same rules as
     * FOSUser's UserManager::findUserByUsernameOrEmail().
     */
    public function findOneByUsernameOrEmail(string $usernameOrEmail): ?User
    {
        if (preg_match('/^.+\@\S+\.\S+$/', $usernameOrEmail)) {
            $user = $this->findOneByEmail($usernameOrEmail);
            if (null !== $user) {
                return $user;
            }
        }

        return $this->findOneByUsername($usernameOrEmail);
    }

    public function loadUserByIdentifier(string $identifier): ?User
    {
        return $this->findOneByUsernameOrEmail($identifier);
    }

    public function findOneByConfirmationToken(string $token): ?User
    {
        return $this->findOneBy(['confirmationToken' => $token]);
    }

    /**
     * Called by Symfony after a successful login when the stored hash uses
     * an old algorithm (the sha512 hashes from FOSUser).
     *
     * Switched off by default with UPGRADE_PASSWORD_HASHES=0: once an
     * account is re-hashed the 3.4 site can no longer check its password,
     * so this must stay off while both sites use the same database.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$this->upgradePasswordHashes || !$user instanceof User) {
            return;
        }

        $user->setPassword($newHashedPassword);
        $user->setSalt(null);
        $this->getEntityManager()->flush();
    }
}
