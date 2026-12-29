<?php

namespace App\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class FixCanonicalNamesCommand extends ContainerCommand
{

    protected function configure()
    {
        $this
        ->setName('app:fix-canonical-names')
        ->setDescription('Fix canonical names for decklists')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $em = $this->getContainer()->get('doctrine')->getManager();
        $texts = $this->getContainer()->get('texts');
        $count = 0;
        
        $decklists = $em->getRepository(\App\Entity\Decklist::class)->findAll();
        foreach($decklists as $decklist) {
            /* @var $decklist \App\Entity\Decklist */
        	$nameCanonical = $texts->slugify($decklist->getName()) . '-' . $decklist->getVersion();
        	if($nameCanonical !== $decklist->getNameCanonical()) {
        		$decklist->setNameCanonical($nameCanonical);
        		$count++;
        	}
        }
        $em->flush();
        $output->writeln(date('c') . " Fixed $count decklist canonical names.");

		return 0;
	}
}
