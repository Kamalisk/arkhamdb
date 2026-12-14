<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'oauth2_auth_code')]
class AuthCode extends OAuthToken
{
    #[ORM\Column(name: 'redirect_uri', type: 'text')]
    protected $redirectUri;

    public function getRedirectUri() { return $this->redirectUri; }
    public function setRedirectUri($redirectUri) { $this->redirectUri = $redirectUri; }
}
