<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;

#[AsCommand(name: 'app:user:disable', description: 'Disable a user: rename username/email to disabled<id> and set enabled=0')]
class DisableUserCommand extends Command
{
    public function __construct(private UserRepository $users, private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('user', InputArgument::REQUIRED, 'Id or email of the user to disable');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $search = trim($input->getArgument('user'));
        $user = ctype_digit($search) ? $this->users->find((int) $search) : $this->users->findOneByEmail($search);

        if (!$user) {
            $output->writeln('<error>User not found</error>');
            return Command::FAILURE;
        }

        $output->writeln(sprintf('Found user #%s: %s <%s>', $user->getId(), $user->getUsername(), $user->getEmail()));

        $question = new ConfirmationQuestion('Confirm disable user? (y/n) ', false);
        if (!$this->getHelper('question')->ask($input, $output, $question)) {
            $output->writeln('<comment>Aborted.</comment>');
            return Command::SUCCESS;
        }

        $disabledBase = 'disabled'.$user->getId();
        // the setters also update the canonical username/email
        $user->setUsername($disabledBase);
        // keep a valid email format
        $user->setEmail($disabledBase.'@disabled.local');
        $user->setEnabled(false);
        $this->em->flush();

        $output->writeln(sprintf('Disabled user #%s => username=%s, email=%s, enabled=0', $user->getId(), $user->getUsername(), $user->getEmail()));

        return Command::SUCCESS;
    }
}
