<?php

namespace AppBundle\Command;

use Symfony\Bundle\FrameworkBundle\Command\ContainerAwareCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;

class DisableUserCommand extends ContainerAwareCommand
{
    protected function configure()
    {
        $this
            ->setName('app:user:disable')
            ->setDescription('Disable a user: rename username/email to disabled<id> and set enabled=0')
            ->addArgument(
                'user',
                InputArgument::REQUIRED,
                'Id or email of the user to disable'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $userManager = $this->getContainer()->get('fos_user.user_manager');

        $search = trim($input->getArgument('user'));
        if (ctype_digit($search)) {
            $user = $userManager->findUserBy(array('id' => (int) $search));
        } else {
            $user = $userManager->findUserByEmail($search);
        }

        if (!$user) {
            $output->writeln('<error>User not found</error>');
            return 1;
        }

        $output->writeln(sprintf('Found user #%s: %s <%s>', $user->getId(), $user->getUsername(), $user->getEmail()));

        $question = new ConfirmationQuestion('Confirm disable user? (y/n) ', false);
        if (!$this->getHelper('question')->ask($input, $output, $question)) {
            $output->writeln('<comment>Aborted.</comment>');
            return 0;
        }

        $disabledBase = 'disabled'.$user->getId();
        $user->setUsername($disabledBase);
        // keep a valid email format
        $user->setEmail($disabledBase.'@disabled.local');
        $user->setEnabled(false);

        // updateUser also refreshes the canonical username/email fields
        $userManager->updateUser($user);

        $output->writeln(sprintf('Disabled user #%s => username=%s, email=%s, enabled=0', $user->getId(), $user->getUsername(), $user->getEmail()));

        return 0;
    }
}
