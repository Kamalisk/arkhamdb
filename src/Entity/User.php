<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Security\Core\User\LegacyPasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * User
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'user')]
#[UniqueEntity(fields: ['usernameCanonical'], errorPath: 'username', message: 'fos_user.username.already_used', groups: ['Registration', 'Profile'])]
#[UniqueEntity(fields: ['emailCanonical'], errorPath: 'email', message: 'fos_user.email.already_used', groups: ['Registration', 'Profile'])]
class User implements UserInterface, LegacyPasswordAuthenticatedUserInterface
{
    // ------------------------------------------------------------------
    // Columns and accessors that used to come from FOSUserBundle's
    // Model\User. Kept 1:1 with the existing `user` table.
    //
    // Canonical username/email are what logins and uniqueness checks use;
    // setUsername()/setEmail() keep them in step, as FOSUser's
    // UserManager::updateCanonicalFields() did.
    // ------------------------------------------------------------------

    const ROLE_DEFAULT = 'ROLE_USER';
    const ROLE_SUPER_ADMIN = 'ROLE_SUPER_ADMIN';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected $id;

    #[ORM\Column(type: 'string', length: 180)]
    #[Assert\NotBlank(message: 'fos_user.username.blank', groups: ['Registration', 'Profile'])]
    #[Assert\Length(min: 2, max: 180, minMessage: 'fos_user.username.short', maxMessage: 'fos_user.username.long', groups: ['Registration', 'Profile'])]
    protected $username;

    #[ORM\Column(name: 'username_canonical', type: 'string', length: 180, unique: true)]
    protected $usernameCanonical;

    #[ORM\Column(type: 'string', length: 180)]
    #[Assert\NotBlank(message: 'fos_user.email.blank', groups: ['Registration', 'Profile'])]
    #[Assert\Length(min: 2, max: 180, minMessage: 'fos_user.email.short', maxMessage: 'fos_user.email.long', groups: ['Registration', 'Profile'])]
    #[Assert\Email(message: 'fos_user.email.invalid', groups: ['Registration', 'Profile'])]
    protected $email;

    #[ORM\Column(name: 'email_canonical', type: 'string', length: 180, unique: true)]
    protected $emailCanonical;

    #[ORM\Column(type: 'boolean')]
    protected $enabled = false;

    /** Old FOSUser sha512 hashes keep their salt; new hashes won't need it. */
    #[ORM\Column(type: 'string', nullable: true)]
    protected $salt;

    #[ORM\Column(type: 'string')]
    protected $password;

    #[ORM\Column(name: 'last_login', type: 'datetime', nullable: true)]
    protected $lastLogin;

    #[ORM\Column(name: 'confirmation_token', type: 'string', length: 180, unique: true, nullable: true)]
    protected $confirmationToken;

    #[ORM\Column(name: 'password_requested_at', type: 'datetime', nullable: true)]
    protected $passwordRequestedAt;

    #[ORM\Column(type: 'array', options: ['comment' => '(DC2Type:array)'])]
    protected $roles = [];

    public function getId() { return $this->id; }
    public function getUsername() { return $this->username; }
    public function setUsername($username) { $this->username = $username; $this->usernameCanonical = self::canonicalize($username); return $this; }
    public function getUsernameCanonical() { return $this->usernameCanonical; }
    public function setUsernameCanonical($usernameCanonical) { $this->usernameCanonical = $usernameCanonical; return $this; }
    public function getEmail() { return $this->email; }
    public function setEmail($email) { $this->email = $email; $this->emailCanonical = self::canonicalize($email); return $this; }
    public function getEmailCanonical() { return $this->emailCanonical; }
    public function setEmailCanonical($emailCanonical) { $this->emailCanonical = $emailCanonical; return $this; }
    public function isEnabled() { return $this->enabled; }
    public function setEnabled($boolean) { $this->enabled = (bool) $boolean; return $this; }
    /** Only set on accounts still using the old sha512 hash. */
    public function getSalt(): ?string { return $this->salt; }
    public function setSalt($salt) { $this->salt = $salt; return $this; }
    public function getPassword(): ?string { return $this->password; }
    public function setPassword($password) { $this->password = $password; return $this; }
    public function getLastLogin() { return $this->lastLogin; }
    public function setLastLogin(?\DateTime $time = null) { $this->lastLogin = $time; return $this; }
    public function getConfirmationToken() { return $this->confirmationToken; }
    public function setConfirmationToken($confirmationToken) { $this->confirmationToken = $confirmationToken; return $this; }
    public function getPasswordRequestedAt() { return $this->passwordRequestedAt; }
    public function setPasswordRequestedAt(?\DateTime $date = null) { $this->passwordRequestedAt = $date; return $this; }
    public function isPasswordRequestNonExpired($ttl)
    {
        return $this->passwordRequestedAt instanceof \DateTime
            && $this->passwordRequestedAt->getTimestamp() + $ttl > time();
    }

    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = static::ROLE_DEFAULT;
        return array_values(array_unique($roles));
    }
    public function setRoles(array $roles)
    {
        $this->roles = [];
        foreach ($roles as $role) $this->addRole($role);
        return $this;
    }
    public function hasRole($role) { return in_array(strtoupper($role), $this->getRoles(), true); }
    public function addRole($role)
    {
        $role = strtoupper($role);
        if ($role !== static::ROLE_DEFAULT && !in_array($role, $this->roles, true)) $this->roles[] = $role;
        return $this;
    }
    public function removeRole($role)
    {
        if (false !== $key = array_search(strtoupper($role), $this->roles, true)) {
            unset($this->roles[$key]);
            $this->roles = array_values($this->roles);
        }
        return $this;
    }
    public function isSuperAdmin() { return $this->hasRole(static::ROLE_SUPER_ADMIN); }
    public function __toString() { return (string) $this->getUsername(); }

    public function getUserIdentifier(): string { return (string) $this->username; }

    #[\Deprecated]
    public function eraseCredentials(): void {}

    /** Same as FOSUser's Canonicalizer. */
    public static function canonicalize(?string $string): ?string
    {
        if (null === $string) {
            return null;
        }
        $encoding = mb_detect_encoding($string);

        return $encoding
            ? mb_convert_case($string, MB_CASE_LOWER, $encoding)
            : mb_convert_case($string, MB_CASE_LOWER);
    }

    // ------------------------------------------------------------------
	public function getMaxNbDecks()
	{
		return 3*(300+floor($this->reputation/ 10));
	}

    /**
     * @var \DateTime
     */
    #[ORM\Column(name: 'date_creation', type: 'datetime')]
    #[Gedmo\Timestampable(on: 'create')]
    private $dateCreation;

    /**
     * @var \DateTime
     */
    #[ORM\Column(name: 'date_update', type: 'datetime')]
    #[Gedmo\Timestampable(on: 'update')]
    private $dateUpdate;

    /**
     * @var integer
     */
    #[ORM\Column(type: 'integer')]
    private $reputation;

    /**
     * @var boolean
     */
    #[ORM\Column(type: 'boolean', nullable: true, options: ['default' => false])]
    private $faq;


    /**
     * @var string
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private $resume;

    /**
     * @var string
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $color;

    /**
     * @var integer
     */
    #[ORM\Column(type: 'integer')]
    private $donation;

    /**
     * @var boolean
     */
    #[ORM\Column(name: 'is_notif_author', type: 'boolean', options: ['default' => true])]
    private $isNotifAuthor = true;

    /**
     * @var boolean
     */
    #[ORM\Column(name: 'is_notif_commenter', type: 'boolean', options: ['default' => true])]
    private $isNotifCommenter = true;

    /**
     * @var boolean
     */
    #[ORM\Column(name: 'is_notif_mention', type: 'boolean', options: ['default' => true])]
    private $isNotifMention = true;

    /**
     * @var boolean
     */
    #[ORM\Column(name: 'is_notif_follow', type: 'boolean', options: ['default' => true])]
    private $isNotifFollow = true;

    /**
     * @var boolean
     */
    #[ORM\Column(name: 'is_notif_successor', type: 'boolean', options: ['default' => true])]
    private $isNotifSuccessor = true;

    /**
     * @var boolean
     */
    #[ORM\Column(name: 'is_share_decks', type: 'boolean', options: ['default' => false])]
    private $isShareDecks = false;

    /**
     * @var boolean
     */
    #[ORM\Column(name: 'is_taboo', type: 'boolean', options: ['default' => false])]
    private $isTaboo = false;

    /**
     * @var string
     */
    #[ORM\Column(type: 'string', length: 512, nullable: true)]
    private $ownedPacks;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Deck::class, mappedBy: 'user', cascade: ['remove'])]
    #[ORM\OrderBy(['dateUpdate' => 'DESC'])]
    private $decks;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Decklist::class, mappedBy: 'user')]
    private $decklists;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Comment::class, mappedBy: 'user')]
    #[ORM\OrderBy(['dateCreation' => 'DESC'])]
    private $comments;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'user')]
    #[ORM\OrderBy(['dateCreation' => 'DESC'])]
    private $reviews;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\ManyToMany(targetEntity: Decklist::class, mappedBy: 'favorites', cascade: ['remove'])]
    private $favorites;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\ManyToMany(targetEntity: Decklist::class, mappedBy: 'votes', cascade: ['remove'])]
    private $votes;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\ManyToMany(targetEntity: Review::class, mappedBy: 'votes', cascade: ['remove'])]
    private $reviewvotes;

	public function __construct()
	{
		$this->reputation = 1;
		$this->donation = 0;
	}

    /**
     * Set dateCreation
     *
     * @param \DateTime $dateCreation
     *
     * @return User
     */
    public function setDateCreation($dateCreation)
    {
        $this->dateCreation = $dateCreation;

        return $this;
    }

    /**
     * Get dateCreation
     *
     * @return \DateTime
     */
    public function getDateCreation()
    {
        return $this->dateCreation;
    }

    /**
     * Set dateUpdate
     *
     * @param \DateTime $dateUpdate
     *
     * @return User
     */
    public function setDateUpdate($dateUpdate)
    {
        $this->dateUpdate = $dateUpdate;

        return $this;
    }

    /**
     * Get dateUpdate
     *
     * @return \DateTime
     */
    public function getDateUpdate()
    {
        return $this->dateUpdate;
    }

    /**
     * Set reputation
     *
     * @param integer $reputation
     *
     * @return User
     */
    public function setReputation($reputation)
    {
        $this->reputation = $reputation;

        return $this;
    }

    /**
     * Get reputation
     *
     * @return integer
     */
    public function getReputation()
    {
        return $this->reputation;
    }


    /**
     * Set faq
     *
     * @param boolean $faq
     *
     * @return User
     */
    public function setFaq($faq)
    {
        $this->faq = $faq;

        return $this;
    }

    /**
     * Get faq
     *
     * @return boolean
     */
    public function getFaq()
    {
        return $this->faq;
    }

    /**
     * Set resume
     *
     * @param string $resume
     *
     * @return User
     */
    public function setResume($resume)
    {
        $this->resume = $resume;

        return $this;
    }

    /**
     * Get resume
     *
     * @return string
     */
    public function getResume()
    {
        return $this->resume;
    }

    /**
     * Set color
     *
     * @param string $color
     *
     * @return User
     */
    public function setColor($color)
    {
        $this->color = $color;

        return $this;
    }

    /**
     * Get color
     *
     * @return string
     */
    public function getColor()
    {
        return $this->color;
    }

    /**
     * Set donation
     *
     * @param integer $donation
     *
     * @return User
     */
    public function setDonation($donation)
    {
        $this->donation = $donation;

        return $this;
    }

    /**
     * Get donation
     *
     * @return integer
     */
    public function getDonation()
    {
        return $this->donation;
    }

    /**
     * Set ownedPacks
     *
     * @param string $ownedPacks
     *
     * @return User
     */
    public function setOwnedPacks($ownedPacks) {
        $this->ownedPacks = $ownedPacks;
        return $this;
    }
    /**
     * Get ownedPacks
     *
     * @return string
     */
    public function getOwnedPacks() {
        return $this->ownedPacks;
    }


    /**
     * Set isNotifAuthor
     *
     * @param boolean $isNotifAuthor
     *
     * @return User
     */
    public function setIsNotifAuthor($isNotifAuthor)
    {
        $this->isNotifAuthor = $isNotifAuthor;

        return $this;
    }

    /**
     * Get isNotifAuthor
     *
     * @return boolean
     */
    public function getIsNotifAuthor()
    {
        return $this->isNotifAuthor;
    }

    /**
     * Set isNotifCommenter
     *
     * @param boolean $isNotifCommenter
     *
     * @return User
     */
    public function setIsNotifCommenter($isNotifCommenter)
    {
        $this->isNotifCommenter = $isNotifCommenter;

        return $this;
    }

    /**
     * Get isNotifCommenter
     *
     * @return boolean
     */
    public function getIsNotifCommenter()
    {
        return $this->isNotifCommenter;
    }

    /**
     * Set isNotifMention
     *
     * @param boolean $isNotifMention
     *
     * @return User
     */
    public function setIsNotifMention($isNotifMention)
    {
        $this->isNotifMention = $isNotifMention;

        return $this;
    }

    /**
     * Get isNotifMention
     *
     * @return boolean
     */
    public function getIsNotifMention()
    {
        return $this->isNotifMention;
    }

    /**
     * Set isNotifFollow
     *
     * @param boolean $isNotifFollow
     *
     * @return User
     */
    public function setIsNotifFollow($isNotifFollow)
    {
        $this->isNotifFollow = $isNotifFollow;

        return $this;
    }

    /**
     * Get isNotifFollow
     *
     * @return boolean
     */
    public function getIsNotifFollow()
    {
        return $this->isNotifFollow;
    }

    /**
     * Set isNotifSuccessor
     *
     * @param boolean $isNotifSuccessor
     *
     * @return User
     */
    public function setIsNotifSuccessor($isNotifSuccessor)
    {
        $this->isNotifSuccessor = $isNotifSuccessor;

        return $this;
    }

    /**
     * Get isNotifSuccessor
     *
     * @return boolean
     */
    public function getIsNotifSuccessor()
    {
        return $this->isNotifSuccessor;
    }

    /**
     * Set isShareDecks
     *
     * @param boolean $isShareDecks
     *
     * @return User
     */
    public function setIsShareDecks($isShareDecks)
    {
        $this->isShareDecks = $isShareDecks;

        return $this;
    }

    /**
     * Get isShareDecks
     *
     * @return boolean
     */
    public function getIsShareDecks()
    {
        return $this->isShareDecks;
    }

    /**
     * Set isTaboo
     *
     * @param boolean $isTaboo
     *
     * @return User
     */
    public function setIsTaboo($isTaboo)
    {
        $this->isTaboo = $isTaboo;

        return $this;
    }

    /**
     * Get isTaboo
     *
     * @return boolean
     */
    public function getIsTaboo()
    {
        return $this->isTaboo;
    }

    /**
     * Add deck
     *
     * @param \App\Entity\Deck $deck
     *
     * @return User
     */
    public function addDeck(\App\Entity\Deck $deck)
    {
        $this->decks[] = $deck;

        return $this;
    }

    /**
     * Remove deck
     *
     * @param \App\Entity\Deck $deck
     */
    public function removeDeck(\App\Entity\Deck $deck)
    {
        $this->decks->removeElement($deck);
    }

    /**
     * Get decks
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getDecks()
    {
        return $this->decks;
    }

    /**
     * Add decklist
     *
     * @param \App\Entity\Decklist $decklist
     *
     * @return User
     */
    public function addDecklist(\App\Entity\Decklist $decklist)
    {
        $this->decklists[] = $decklist;

        return $this;
    }

    /**
     * Remove decklist
     *
     * @param \App\Entity\Decklist $decklist
     */
    public function removeDecklist(\App\Entity\Decklist $decklist)
    {
        $this->decklists->removeElement($decklist);
    }

    /**
     * Get decklists
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getDecklists()
    {
        return $this->decklists;
    }

    /**
     * Add comment
     *
     * @param \App\Entity\Comment $comment
     *
     * @return User
     */
    public function addComment(\App\Entity\Comment $comment)
    {
        $this->comments[] = $comment;

        return $this;
    }

    /**
     * Remove comment
     *
     * @param \App\Entity\Comment $comment
     */
    public function removeComment(\App\Entity\Comment $comment)
    {
        $this->comments->removeElement($comment);
    }

    /**
     * Get comments
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getComments()
    {
        return $this->comments;
    }

    /**
     * Add review
     *
     * @param \App\Entity\Review $review
     *
     * @return User
     */
    public function addReview(\App\Entity\Review $review)
    {
        $this->reviews[] = $review;

        return $this;
    }

    /**
     * Remove review
     *
     * @param \App\Entity\Review $review
     */
    public function removeReview(\App\Entity\Review $review)
    {
        $this->reviews->removeElement($review);
    }

    /**
     * Get reviews
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getReviews()
    {
        return $this->reviews;
    }

    /**
     * Add favorite
     *
     * @param \App\Entity\Decklist $favorite
     *
     * @return User
     */
    public function addFavorite(\App\Entity\Decklist $favorite)
    {
		$favorite->addFavorite($this);
        $this->favorites[] = $favorite;

        return $this;
    }

    /**
     * Remove favorite
     *
     * @param \App\Entity\Decklist $favorite
     */
    public function removeFavorite(\App\Entity\Decklist $favorite)
    {
    	$favorite->removeFavorite($this);
        $this->favorites->removeElement($favorite);
    }

    /**
     * Get favorites
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getFavorites()
    {
        return $this->favorites;
    }

    /**
     * Add vote
     *
     * @param \App\Entity\Decklist $vote
     *
     * @return User
     */
    public function addVote(\App\Entity\Decklist $vote)
    {
		$vote->addVote($this);
        $this->votes[] = $vote;

        return $this;
    }

    /**
     * Remove vote
     *
     * @param \App\Entity\Decklist $vote
     */
    public function removeVote(\App\Entity\Decklist $vote)
    {
    	$vote->removeVote($this);
        $this->votes->removeElement($vote);
    }

    /**
     * Get votes
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getVotes()
    {
        return $this->votes;
    }

    /**
     * Add reviewvote
     *
     * @param \App\Entity\Review $reviewvote
     *
     * @return User
     */
    public function addReviewvote(\App\Entity\Review $reviewvote)
    {
        $reviewvote->addVote($this);
        $this->reviewvotes[] = $reviewvote;
        return $this;
    }

    /**
     * Remove reviewvote
     *
     * @param \App\Entity\Review $reviewvote
     */
    public function removeReviewvote(\App\Entity\Review $reviewvote)
    {
        $this->reviewvotes->removeElement($reviewvote);
    }

    /**
     * Get reviewvotes
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getReviewvotes()
    {
        return $this->reviewvotes;
    }
    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\ManyToMany(targetEntity: User::class, mappedBy: 'followers')]
    private $following;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'following')]
    #[ORM\JoinTable(name: 'follow')]
    #[ORM\JoinColumn(name: 'following_id', referencedColumnName: 'id')]
    #[ORM\InverseJoinColumn(name: 'follower_id', referencedColumnName: 'id')]
    private $followers;


    /**
     * Add following
     *
     * @param \App\Entity\User $following
     *
     * @return User
     */
    public function addFollowing(\App\Entity\User $following)
    {
        $this->following[] = $following;

        return $this;
    }

    /**
     * Remove following
     *
     * @param \App\Entity\User $following
     */
    public function removeFollowing(\App\Entity\User $following)
    {
        $this->following->removeElement($following);
    }

    /**
     * Get following
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getFollowing()
    {
        return $this->following;
    }

    /**
     * Add follower
     *
     * @param \App\Entity\User $follower
     *
     * @return User
     */
    public function addFollower(\App\Entity\User $follower)
    {
        $this->followers[] = $follower;

        return $this;
    }

    /**
     * Remove follower
     *
     * @param \App\Entity\User $follower
     */
    public function removeFollower(\App\Entity\User $follower)
    {
        $this->followers->removeElement($follower);
    }

    /**
     * Get followers
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getFollowers()
    {
        return $this->followers;
    }
}
