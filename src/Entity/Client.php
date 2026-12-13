<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * OAuth client. The random_id/secret/redirect_uris/allowed_grant_types columns
 * used to come from FOSOAuthServerBundle's mapped superclass.
 */
#[ORM\Entity]
#[ORM\Table(name: 'oauth2_client')]
class Client
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected $id;

    #[ORM\Column(name: 'random_id', type: 'string')]
    protected $randomId;

    #[ORM\Column(name: 'redirect_uris', type: 'array', options: ['comment' => '(DC2Type:array)'])]
    protected $redirectUris = [];

    #[ORM\Column(type: 'string')]
    protected $secret;

    #[ORM\Column(name: 'allowed_grant_types', type: 'array', options: ['comment' => '(DC2Type:array)'])]
    protected $allowedGrantTypes = [];

    #[ORM\Column(type: 'string')]
    protected $name;

    public function getId() { return $this->id; }
    public function getRandomId() { return $this->randomId; }
    public function setRandomId($random) { $this->randomId = $random; }
    /** Public client id as FOSOAuthServerBundle formats it: "<id>_<random_id>". */
    public function getPublicId() { return sprintf('%s_%s', $this->id, $this->randomId); }
    public function getSecret() { return $this->secret; }
    public function setSecret($secret) { $this->secret = $secret; }
    public function checkSecret($secret) { return null === $this->secret || hash_equals($this->secret, (string) $secret); }
    public function getRedirectUris() { return $this->redirectUris; }
    public function setRedirectUris(array $redirectUris) { $this->redirectUris = $redirectUris; }
    public function getAllowedGrantTypes() { return $this->allowedGrantTypes; }
    public function setAllowedGrantTypes(array $grantTypes) { $this->allowedGrantTypes = $grantTypes; }
    public function getName() { return $this->name; }
    public function setName($name) { $this->name = $name; }
}
