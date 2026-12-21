<?php

namespace App\Command;

use App\Helper\DeckValidationHelper;
use App\Service\CardsData;
use App\Service\Texts;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Container\ContainerInterface;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Service\ServiceSubscriberInterface;
use Twig\Environment;

/**
 * Replaces Symfony 3's ContainerAwareCommand for the ported commands:
 * $this->getContainer()->get('doctrine') and ->getParameter('x') keep working,
 * but only for the services listed here (a lazy, type-checked service locator,
 * not the whole container). New code should inject services in the constructor.
 */
abstract class ContainerCommand extends Command implements ServiceSubscriberInterface
{
    private ContainerInterface $locator;

    public function __construct(ContainerInterface $container)
    {
        $this->locator = $container;
        parent::__construct();
    }

    public static function getSubscribedServices(): array
    {
        return [
            'doctrine' => ManagerRegistry::class,
            'parameter_bag' => ContainerBagInterface::class,
            'router' => RouterInterface::class,
            'twig' => Environment::class,
            'assets.packages' => '?'.Packages::class,
            'cards_data' => CardsData::class,
            'texts' => Texts::class,
            'deck_validation_helper' => DeckValidationHelper::class,
        ];
    }

    protected function getContainer(): object
    {
        $locator = $this->locator;

        return new class($locator) {
            public function __construct(private ContainerInterface $locator) {}
            public function get(string $id): mixed { return $this->locator->get($id); }
            public function has(string $id): bool { return $this->locator->has($id); }
            public function getParameter(string $name): mixed { return $this->locator->get('parameter_bag')->get($name); }
        };
    }
}
