<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Columns shared by the three OAuth token tables. They used to come from
 * FOSOAuthServerBundle's mapped superclasses; FOSOAuthServerBundle itself goes
 * in Phase 3 (league/oauth2-server-bundle).
 */
#[ORM\MappedSuperclass]
abstract class OAuthToken
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected $id;

    #[ORM\ManyToOne(targetEntity: Client::class)]
    #[ORM\JoinColumn(name: 'client_id', referencedColumnName: 'id')]
    protected $client;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id')]
    protected $user;

    #[ORM\Column(type: 'string', unique: true)]
    protected $token;

    #[ORM\Column(name: 'expires_at', type: 'integer', nullable: true)]
    protected $expiresAt;

    #[ORM\Column(type: 'string', nullable: true)]
    protected $scope;

    public function getId() { return $this->id; }
    public function getClient() { return $this->client; }
    public function setClient(Client $client) { $this->client = $client; }
    public function getClientId() { return $this->client ? $this->client->getPublicId() : null; }
    public function getUser() { return $this->user; }
    public function setUser(User $user) { $this->user = $user; }
    public function getToken() { return $this->token; }
    public function setToken($token) { $this->token = $token; }
    public function getExpiresAt() { return $this->expiresAt; }
    public function setExpiresAt($timestamp) { $this->expiresAt = $timestamp; }
    public function getExpiresIn() { return $this->expiresAt ? $this->expiresAt - time() : PHP_INT_MAX; }
    public function hasExpired() { return $this->expiresAt ? time() > $this->expiresAt : false; }
    public function getScope() { return $this->scope; }
    public function setScope($scope) { $this->scope = $scope; }
}
