<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'oauth2_refresh_token')]
class RefreshToken extends OAuthToken
{
}
