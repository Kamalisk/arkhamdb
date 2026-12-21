<?php

namespace App\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class DeleteDecklistCommand extends ContainerCommand
{

	protected function configure()
	{
		$this
		->setName('app:decklist:delete')
		->setDescription('Delete one decklist')
        ->addArgument(
            'decklist_id',
            InputArgument::REQUIRED,
            'Id of the decklist'
        )
		;
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$em = $this->getContainer()->get('doctrine')->getManager();
		
		$decklist_id = $input->getArgument('decklist_id');
		$decklist = $em->getRepository(\App\Entity\Decklist::class)->find($decklist_id);
		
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
		
		$em->flush();
		$em->remove($decklist);
		$em->flush();
		
		$output->writeln("Decklist deleted");

		return 0;
	}
}
