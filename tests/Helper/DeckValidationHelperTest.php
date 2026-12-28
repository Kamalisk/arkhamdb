<?php

namespace App\Tests\Helper;

use App\Entity\Card;
use App\Entity\Deck;
use App\Entity\Deckslot;
use App\Entity\Faction;
use App\Entity\Type;
use App\Helper\DeckValidationHelper;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Restrictions and deck requirements don't always have an "investigator" or
 * "card" part. Reading a missing one logged a warning on every deck save
 * (phpunit.dist.xml makes warnings fail the test).
 */
final class DeckValidationHelperTest extends TestCase
{
    public static function cards(): iterable
    {
        // restrictions, the investigator's deck requirements, deck limit, allowed?
        yield 'no restrictions' => [null, 'size:30', 2, true];
        yield 'restriction without an investigator' => ['trait:Mystic', 'size:30', 2, true];
        yield 'restricted to this investigator' => ['investigator:01001', 'size:30', 2, true];
        yield 'restricted to another investigator' => ['investigator:01002', 'size:30', 2, false];
        // Deck limit 0: allowed only because the investigator requires the card.
        yield 'required card' => [null, 'size:30, card:01006', 0, true];
        yield 'requirements without a card' => [null, 'size:30', 0, false];
        yield 'other card required' => [null, 'size:30, card:01007', 0, false];
    }

    #[DataProvider('cards')]
    public function testCanIncludeCard(?string $restrictions, string $requirements, int $deckLimit, bool $allowed): void
    {
        $investigator = new Card();
        $investigator->setCode('01001');
        $investigator->setDeckRequirements($requirements);
        $deck = new Deck();
        $deck->setCharacter($investigator);

        $type = new Type();
        $type->setCode('asset');
        $faction = new Faction();
        $faction->setCode('neutral');
        $card = new Card();
        $card->setCode('01006');
        $card->setType($type);
        $card->setFaction($faction);
        $card->setRestrictions($restrictions);
        $card->setDeckLimit($deckLimit);
        $slot = new Deckslot();
        $slot->setCard($card);
        $slot->setQuantity(1);

        $helper = new DeckValidationHelper($this->createStub(EntityManagerInterface::class));

        // A deck option that refuses every card no earlier rule has allowed.
        $refuseTheRest = [(object) ['not' => true]];

        $this->assertSame($allowed, $helper->canIncludeCard($deck, $slot, $refuseTheRest));
    }
}
