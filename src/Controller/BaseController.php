<?php

namespace App\Controller;

use App\Helper\DeckValidationHelper;
use App\Model\DeckManager;
use App\Model\DecklistFactory;
use App\Model\DecklistManager;
use App\Service\CardsData;
use App\Service\Decks;
use App\Service\Diff;
use App\Service\Texts;
use App\Service\Uuid;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Asset\Packages;

/**
 * Base for the ported Symfony 3 controllers. Symfony 7's AbstractController no
 * longer has get('any.service') or getDoctrine(); this keeps those calls working
 * for the services listed below (a lazy service locator, not the container).
 * New code should use constructor or action-argument injection instead.
 */
abstract class BaseController extends AbstractController
{
    public static function getSubscribedServices(): array
    {
        return array_merge(parent::getSubscribedServices(), [
            'doctrine' => ManagerRegistry::class,
            'logger' => LoggerInterface::class,
            'assets.packages' => '?'.Packages::class,
            'cards_data' => CardsData::class,
            'texts' => Texts::class,
            'decks' => Decks::class,
            'diff' => Diff::class,
            'deck_validation_helper' => DeckValidationHelper::class,
            'decklist_factory' => DecklistFactory::class,
            'decklist_manager' => DecklistManager::class,
            'deck_manager' => DeckManager::class,
            'uuid' => Uuid::class,
            'mailer' => '?'.\Symfony\Component\Mailer\MailerInterface::class,
        ]);
    }

    protected function get(string $id): mixed
    {
        // the session is no longer a service; it lives on the request
        if ($id === 'session') {
            return $this->container->get('request_stack')->getSession();
        }

        return $this->container->get($id);
    }

    protected function getDoctrine(): ManagerRegistry
    {
        return $this->container->get('doctrine');
    }
}
