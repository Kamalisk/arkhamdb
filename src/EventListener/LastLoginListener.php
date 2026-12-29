<?php

namespace App\EventListener;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Records user.last_login on every login, as FOSUser's LastLoginListener did
 * (form login and remember-me cookie). Stateless API logins are skipped:
 * they authenticate on every request.
 */
#[AsEventListener]
class LastLoginListener
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function __invoke(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User || !in_array($event->getFirewallName(), ['main', 'oauth_authorize'], true)) {
            return;
        }

        $user->setLastLogin(new \DateTime());
        $this->em->flush();
    }
}
