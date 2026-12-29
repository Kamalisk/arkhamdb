<?php

namespace App\Command;

use App\Entity\User;
use App\Service\AccountMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Sends the registration confirmation email again to every account that
 * hasn't confirmed it yet.
 */
#[AsCommand(name: 'app:resend', description: 'Resend confirmation e-mails')]
class ResendCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private AccountMailer $mailer)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // FOSUser also put password reset tokens in confirmation_token, so
        // only disabled accounts are still waiting for their confirmation.
        $users = $this->em->getRepository(User::class)->createQueryBuilder('u')
            ->where('u.confirmationToken IS NOT NULL')
            ->andWhere('u.enabled = false')
            ->getQuery()
            ->toIterable();

        $count = 0;
        foreach ($users as $user) {
            $output->writeln($user->getEmail());
            $this->mailer->sendConfirmationEmail($user);
            $this->em->detach($user);
            ++$count;
            sleep(1);
        }

        $output->writeln(sprintf(' Sent %d e-mails.', $count));

        return Command::SUCCESS;
    }
}
