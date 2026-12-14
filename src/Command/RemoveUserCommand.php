<?php

namespace App\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class RemoveUserCommand extends ContainerCommand
{

    protected function configure()
    {
        $this
            ->setName('app:user:remove')
            ->setDescription('Lock one user and delete all its content')
            ->addArgument(
                'user_id',
                InputArgument::REQUIRED,
                'Id of the user'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $em = $this->getContainer()->get('doctrine')->getManager();

        $user_id = $input->getArgument('user_id');
        $user = $em->getRepository(\App\Entity\User::class)->find($user_id);

        if(!$user) {
            $output->writeln("User not found");
            return 0;
        }

        $output->writeln("User ".$user->getUsername());

        $decks = $em->getRepository(\App\Entity\Deck::class)->findBy(array(
            'user' => $user
        ));

        $output->writeln(count($decks)." decks");

        foreach($decks as $deck)
        {
            $children = $em->getRepository(\App\Entity\Decklist::class)->findBy(array(
                'parent' => $deck
            ));
            foreach($children as $child) {
                $child->setParent(null);
            }
            $em->remove($deck);
        }

        $output->writeln("Decks deleted");

        $decklists = $em->getRepository(\App\Entity\Decklist::class)->findBy(array(
            'user' => $user
        ));

        $output->writeln(count($decklists)." decklists");

        foreach($decklists as $decklist)
        {
            $successors = $em->getRepository(\App\Entity\Decklist::class)->findBy(array(
                'precedent' => $decklist
            ));
            foreach($successors as $successor) {
                /* @var $successor \App\Entity\Decklist */
                $successor->setPrecedent(null);
            }

            $children = $em->getRepository(\App\Entity\Deck::class)->findBy(array(
                'parent' => $decklist
            ));
            foreach($children as $child) {
                /* @var $child \App\Entity\Deck */
                $child->setParent(null);
            }

            $em->remove($decklist);
        }

        $output->writeln("Decklists deleted");

        $user->setLocked(TRUE);

        $output->writeln("User locked");

        $em->flush();

		return 0;
	}
}
