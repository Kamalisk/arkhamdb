<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Shared code for app:user:promote and app:user:demote, which replace FOSUserBundle's
 * fos:user:promote and fos:user:demote.
 */
abstract class UserRoleCommand extends Command
{
    public function __construct(private UserRepository $users, private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('user', InputArgument::REQUIRED, 'Id, username or email of the user')
            ->addArgument('role', InputArgument::OPTIONAL, 'The role (ROLE_ADMIN gives access to /admin)', 'ROLE_ADMIN');
    }

    /** Changes the user's roles; returns false if there was nothing to change. */
    abstract protected function changeRole(\App\Entity\User $user, string $role): bool;

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $search = trim($input->getArgument('user'));
        $role = strtoupper(trim($input->getArgument('role')));
        if (!preg_match('/^ROLE_[A-Z_]+$/', $role) || $role === 'ROLE_USER') {
            $output->writeln('<error>The role must look like ROLE_SOMETHING, and ROLE_USER is always given.</error>');
            return Command::FAILURE;
        }

        $user = ctype_digit($search) ? $this->users->find((int) $search) : $this->users->findOneByUsernameOrEmail($search);
        if (!$user) {
            $output->writeln('<error>User not found</error>');
            return Command::FAILURE;
        }

        $label = sprintf('#%s %s', $user->getId(), $user->getUsername());
        if (!$this->changeRole($user, $role)) {
            $output->writeln(sprintf('<comment>Nothing to do: %s roles are %s.</comment>', $label, implode(', ', $user->getRoles())));
            return Command::SUCCESS;
        }
        $this->em->flush();

        $output->writeln(sprintf('%s now has roles: %s', $label, implode(', ', $user->getRoles())));
        return Command::SUCCESS;
    }
}
