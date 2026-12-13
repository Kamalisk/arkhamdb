<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'oauth2_access_token')]
class AccessToken extends OAuthToken
{
}
