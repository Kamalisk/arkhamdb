<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

/**
 * Review
 */
#[ORM\Entity()]
#[ORM\Table(name: 'review')]
class Review implements \JsonSerializable
{

    public function jsonSerialize(): mixed {
        $obj = [];
        $obj['code'] = $this->getCard()->getCode();
        $obj['html'] = $this->getTextHtml();
        $obj['text'] = $this->getTextMd();
        $obj['updated'] = $this->getDateUpdate();
        return $obj;
    }
    /**
     * @var integer
     */
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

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
     * @var string
     */
    #[ORM\Column(name: 'text_md', type: 'text')]
    private $textMd;

    /**
     * @var string
     */
    #[ORM\Column(name: 'text_html', type: 'text')]
    private $textHtml;

    /**
     * @var integer
     */
    #[ORM\Column(name: 'nb_votes', type: 'smallint')]
    private $nbVotes;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Reviewcomment::class, mappedBy: 'review', cascade: ['persist'])]
    private $comments;

    /**
     * @var \App\Entity\Card
     */
    #[ORM\ManyToOne(targetEntity: Card::class, inversedBy: 'reviews')]
    #[ORM\JoinColumn(name: 'card_id', referencedColumnName: 'id')]
    private $card;

    /**
     * @var \App\Entity\User
     */
    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'reviews')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id')]
    private $user;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'reviewvotes', cascade: ['persist'])]
    #[ORM\JoinTable(name: 'reviewvote')]
    #[ORM\JoinColumn(name: 'review_id', referencedColumnName: 'id')]
    #[ORM\InverseJoinColumn(name: 'user_id', referencedColumnName: 'id')]
    private $votes;

    /**
     * @var boolean
     */
    #[ORM\Column(name: 'is_faq', type: 'boolean')]
    private $faq;

    /**
     * @var boolean
     */
    #[ORM\Column(name: 'is_question', type: 'boolean', options: ['default' => false])]
    private $question;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->comments = new \Doctrine\Common\Collections\ArrayCollection();
        $this->votes = new \Doctrine\Common\Collections\ArrayCollection();
    }

    /**
     * Get id
     *
     * @return integer
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Set dateCreation
     *
     * @param \DateTime $dateCreation
     *
     * @return Review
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
     * @return Review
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
     * Set textMd
     *
     * @param string $textMd
     *
     * @return Review
     */
    public function setTextMd($textMd)
    {
        $this->textMd = $textMd;

        return $this;
    }

    /**
     * Get textMd
     *
     * @return string
     */
    public function getTextMd()
    {
        return $this->textMd;
    }

    /**
     * Set textHtml
     *
     * @param string $textHtml
     *
     * @return Review
     */
    public function setTextHtml($textHtml)
    {
        $this->textHtml = $textHtml;

        return $this;
    }

    /**
     * Get textHtml
     *
     * @return string
     */
    public function getTextHtml()
    {
        return $this->textHtml;
    }

    /**
     * Set nbVotes
     *
     * @param integer $nbVotes
     *
     * @return Review
     */
    public function setNbVotes($nbVotes)
    {
        $this->nbVotes = $nbVotes;

        return $this;
    }

    /**
     * Get nbVotes
     *
     * @return integer
     */
    public function getNbVotes()
    {
        return $this->nbVotes;
    }
    
    /**
     * Set faq
     *
     * @param boolean $faq
     *
     * @return Review
     */
    public function setFaq($faq)
    {
        $this->faq = $faq;

        return $this;
    }

    /**
     * Get faq
     *
     * @return integer
     */
    public function getFaq()
    {
        return $this->faq;
    }

    /**
     * Set question
     *
     * @param boolean $question
     *
     * @return Review
     */
    public function setQuestion($question)
    {
        $this->question = $question;

        return $this;
    }

    /**
     * Get question
     *
     * @return integer
     */
    public function getQuestion()
    {
        return $this->question;
    }

    /**
     * Add comment
     *
     * @param \App\Entity\Reviewcomment $comment
     *
     * @return Review
     */
    public function addComment(\App\Entity\Reviewcomment $comment)
    {
        $this->comments[] = $comment;

        return $this;
    }

    /**
     * Remove comment
     *
     * @param \App\Entity\Reviewcomment $comment
     */
    public function removeComment(\App\Entity\Reviewcomment $comment)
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
     * Set card
     *
     * @param \App\Entity\Card $card
     *
     * @return Review
     */
    public function setCard(?\App\Entity\Card $card = null)
    {
        $this->card = $card;

        return $this;
    }

    /**
     * Get card
     *
     * @return \App\Entity\Card
     */
    public function getCard()
    {
        return $this->card;
    }

    /**
     * Set user
     *
     * @param \App\Entity\User $user
     *
     * @return Review
     */
    public function setUser(?\App\Entity\User $user = null)
    {
        $this->user = $user;

        return $this;
    }

    /**
     * Get user
     *
     * @return \App\Entity\User
     */
    public function getUser()
    {
        return $this->user;
    }

    /**
     * Add vote
     *
     * @param \App\Entity\User $vote
     *
     * @return Review
     */
    public function addVote(\App\Entity\User $vote)
    {
        $this->votes[] = $vote;

        return $this;
    }

    /**
     * Remove vote
     *
     * @param \App\Entity\User $vote
     */
    public function removeVote(\App\Entity\User $vote)
    {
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
}

