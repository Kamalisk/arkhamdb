<?php

namespace App\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class DeleteInactiveCommand extends ContainerCommand
{

    protected function configure()
    {
        $this
        ->setName('app:inactive-users')
        ->setDescription('Delete users inactive since 48 hours')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $em = $this->getContainer()->get('doctrine')->getManager();
        $limit = new \DateTime();
        $limit->sub(new \DateInterval('PT48H'));
        $count = 0;

        $users = $em->getRepository(\App\Entity\User::class)->findBy(array('enabled' => false));
        foreach($users as $user) {
            /* @var $user App\Entity\User */
            if($user->getDateCreation() < $limit) {
                $count++;
                $em->remove($user);
            }
        }
        $em->flush();
        $output->writeln(date('c') . " Delete $count inactive users.");

		return 0;
	}
}
