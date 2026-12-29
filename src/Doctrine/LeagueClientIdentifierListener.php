<?php

namespace App\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Events;
use League\Bundle\OAuth2ServerBundle\Model\AbstractClient;

/**
 * Widens league_oauth2_client.identifier from 32 to 80 characters, so the
 * client ids issued by FOSOAuthServerBundle ("<id>_<random>", about 52
 * characters) can be kept when the clients are imported. The columns that
 * reference it follow the new length.
 */
#[AsDoctrineListener(event: Events::loadClassMetadata)]
class LeagueClientIdentifierListener
{
    public const LENGTH = 80;

    public function loadClassMetadata(LoadClassMetadataEventArgs $args): void
    {
        $metadata = $args->getClassMetadata();
        if (is_a($metadata->getName(), AbstractClient::class, true) && isset($metadata->fieldMappings['identifier'])) {
            $metadata->fieldMappings['identifier']->length = self::LENGTH;
        }
    }
}
