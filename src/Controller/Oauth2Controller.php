<?php

namespace App\Controller;

use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use App\Entity\Deck;
use App\Entity\Deckslot;
use Symfony\Component\HttpFoundation\JsonResponse;

#[Security(name: 'oauth2', scopes: ['decks'])]
class Oauth2Controller extends BaseController
{
	/**
	 * All the Decks
	 *
	 * Get the description of all the Decks of the authenticated user
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Deck')]
	#[OA\Response(response: 200, description: 'Success')]
	public function listDecksAction(Request $request)
	{
		$response = new Response();
		$response->headers->add(array('Access-Control-Allow-Origin' => '*'));

		/* @var $decks Deck[] */
		$decks = $this->getDoctrine()->getRepository(\App\Entity\Deck::class)->findBy(['user' => $this->getUser()]);

		$dateUpdates = array_map(function ($deck) {
			return $deck->getDateUpdate();
		}, $decks);

		if (!empty($dateUpdates)) {
			$response->setLastModified(max($dateUpdates));
			if ($response->isNotModified($request)) {
				return $response;
			}
		}

		$content = json_encode($decks);

		$response->headers->set('Content-Type', 'application/json');
		$response->setContent($content);
		return $response;
	}


	/**
	 * Load One Deck
	 *
	 * Get the description of one Deck of the authenticated user
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Deck')]
	#[OA\Parameter(name: 'id', in: 'path', required: true, description: 'The numeric identifier of the Deck to load', schema: new OA\Schema(type: 'integer'))]
	#[OA\Response(response: 200, description: 'Success')]
	public function loadDeckAction($id)
	{
		$response = new Response();
		$response->headers->add(array('Access-Control-Allow-Origin' => '*'));

		/* @var $deck Deck */
		$deck = $this->getDoctrine()->getRepository(\App\Entity\Deck::class)->find($id);
		if (!$deck) {
			throw $this->createNotFoundException('Deck not found.');
		}

		if($deck->getUser()->getId() !== $this->getUser()->getId() &&
			!$deck->getUser()->getIsShareDecks()) {
			throw $this->createAccessDeniedException("Access denied to this object.");
		}


		$content = json_encode($deck);

		$response->headers->set('Content-Type', 'application/json');
		$response->setContent($content);
		return $response;
	}

	/**
	 * Create a New Deck
	 *
	 * Create a new deck for the authenticated user.
	 * An investigator is required, and the deck will be created empty with only
	 * the 'required' cards for that investigator.
	 * If successful, id of new Deck is in the msg.
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Deck')]
	#[OA\RequestBody(content: new OA\MediaType(mediaType: 'application/x-www-form-urlencoded', schema: new OA\Schema(required: ['investigator'], properties: [new OA\Property(property: 'investigator', type: 'string', description: 'Code of the investigator card.'), new OA\Property(property: 'name', type: 'string', description: 'Name of the Deck. A default name will be generated if it is not specified.'), new OA\Property(property: 'taboo', type: 'integer', description: 'Taboo set that this deck conforms to.'), new OA\Property(property: 'meta', type: 'string', description: 'JSON formatted meta data')])))]
	#[OA\Response(response: 200, description: 'Success')]
	public function newDeckAction(Request $request)
	{
		/* @var $em \Doctrine\ORM\EntityManager */
		$em = $this->getDoctrine()->getManager();

		$investigator = false;
		$investigator_code = \App\Util\LegacyFilter::sanitizeString($request->get('investigator'), false);
		if ($investigator_code && $card = $em->getRepository(\App\Entity\Card::class)->findOneBy(["code" => $investigator_code])){
			$investigator = $card = $em->getRepository(\App\Entity\Card::class)->findOneBy(["code" => $investigator_code]);
		}

		if (!$investigator) {
			return new JsonResponse([
				'success' => FALSE,
				'msg' => "investigator is required to build a new deck."
			]);
		}

		$tags = [ $investigator->getFaction()->getCode() ];
		$cards_to_add = [];

		// Parse deck requirements and pre-fill deck with needed cards
		if ($investigator->getDeckRequirements()){
			$deck_requirements = $this->get('deck_validation_helper')->parseReqString($investigator->getDeckRequirements());
			if (isset($deck_requirements['card']) && $deck_requirements['card']){
				foreach($deck_requirements['card'] as $card_code => $alternates){
					if ($card_code){
						$card_to_add = $em->getRepository(\App\Entity\Card::class)->findOneBy(array("code" => $card_code));
						if ($card_to_add){
							$cards_to_add[] = $card_to_add;
						}
					}
				}
			}

			// add random deck requirements here
			// should add a flag so the user can choose to add these or not
			if (isset($deck_requirements['random']) && $deck_requirements['random']){
				foreach($deck_requirements['random'] as $random){
					if (isset($random['target']) && $random['target']){
						if ($random['target'] === "subtype"){
							$subtype = $em->getRepository(\App\Entity\Subtype::class)->findOneBy(array("code" => $random['value']));
							//$valid_targets = $em->getRepository(\App\Entity\Card::class)->findBy(array("subtype" => $subtype->getId() ));
							$valid_targets = $em->getRepository(\App\Entity\Card::class)->findBy(array("name" => "Random Basic Weakness" ));
							//print_r($subtype->getId());
							if ($valid_targets){
								$key = array_rand($valid_targets);
								// should disable adding random weakness
								$cards_to_add[] = $valid_targets[$key];
							}
						}
					}
				}
			}
		}

		$pack = $investigator->getPack();
		$name = \App\Util\LegacyFilter::sanitizeString($request->get('name'), false);
		if(!$name) {
			// Set a default name if one was not provided.
			$name = sprintf("%s", $investigator->getName());
			if ($investigator->getFaction()->getCode() == "guardian"){
				$name = sprintf("The Adventures of %s", $investigator->getName());
			} else if ($investigator->getFaction()->getCode() == "seeker"){
				$name = sprintf("%s Investigates", $investigator->getName());
			} else if ($investigator->getFaction()->getCode() == "mystic"){
				$name = sprintf("The %s Mysteries", $investigator->getName());
			} else if ($investigator->getFaction()->getCode() == "rogue"){
				$name = sprintf("The %s Job", $investigator->getName());
			} else if ($investigator->getFaction()->getCode() == "survivor"){
				$name = sprintf("%s on the Road", $investigator->getName());
			}
		}
		$taboo = filter_var($request->get('taboo', 0), FILTER_SANITIZE_NUMBER_INT);
		if ($taboo){
			$taboo = $em->getRepository(\App\Entity\Taboo::class)->find($taboo);
		}
		if (!$taboo){
			$taboo = null;
		}

		$meta = \App\Util\LegacyFilter::sanitizeString($request->get('meta', ""), false);
		$meta_json = "";
		if ($meta){
			// if meta is set, we only allow valid json
			try {
				$meta_json = json_decode($meta);
			} catch (Exception $e){
				$meta_json = "";
			}
			if (!$meta_json){
				$meta_json = "";
			}
		}

		$deck = new Deck();
		// Make most of these fields empty by default, they can be set later.
		$deck->setDescriptionMd("");
		$deck->setCharacter($investigator);
		$deck->setLastPack($pack);
		$deck->setName($name);
		$deck->setTaboo($taboo);
		if ($meta_json){
			$deck->setMeta($meta);
		} else {
			$deck->setMeta("");
		}
		$deck->setProblem('too_few_cards');
		$deck->setTags(join(' ', array_unique($tags)));
		$deck->setUser($this->getUser());

		foreach ( $cards_to_add as $card) {
			$slot = new Deckslot ();
			$slot->setQuantity ( $card->getDeckLimit() );
			$slot->setCard ( $card );
			$slot->setDeck ( $deck );
			$slot->setIgnoreDeckLimit (0);
			$deck->addSlot ( $slot );
		}
		$em->persist($deck);
		$em->flush();

		// Return a successful deck with just the required cards.
		return new JsonResponse([

				'success' => TRUE,
				'msg' => $deck->getId()
		]);
	}

	/**
	 * Upgrade One Deck
	 *
	 * Upgrade a deck of the authenticated user. Takes a parameter for the amount of XP earned + a list of exiled cards.
	 * This also serves to lock changes so that future card swaps are properly accounted for in the campaign XP.
	 * If successful, the id of the new Deck is in the msg.
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Deck')]
	#[OA\Parameter(name: 'id', in: 'path', required: true, description: 'The numeric identifier of the Deck to update.', schema: new OA\Schema(type: 'integer'))]
	#[OA\RequestBody(content: new OA\MediaType(mediaType: 'application/x-www-form-urlencoded', schema: new OA\Schema(required: ['xp'], properties: [new OA\Property(property: 'xp', type: 'integer', description: 'Number of XP earned to apply to the upgrade'), new OA\Property(property: 'exiles', type: 'string', description: 'Optional comma separated list of card codes to \'exile\'. All passed codes must be present in the existing deck and must be exilable cards.'), new OA\Property(property: 'meta', type: 'string', description: 'JSON formatted meta data')])))]
	#[OA\Response(response: 200, description: 'Success')]
	public function upgradeDeckAction($id, Request $request) {
		/* @var $em \Doctrine\ORM\EntityManager */
		$em = $this->getDoctrine()->getManager();

		if(!$id) {
			return new JsonResponse([
				'success' => FALSE,
				'msg' => 'id of deck is required.'
			]);
		}

		/* @var $deck Deck */
		$deck = $em->getRepository(\App\Entity\Deck::class)->find($id);
		if (!$deck){
			return false;
		}
		if ($deck->getNextDeck()) {
			return new JsonResponse([
				'success' => FALSE,
				'msg' => 'Deck is locked.'
			]);
		}
		$is_owner = $this->getUser() && $this->getUser()->getId() == $deck->getUser()->getId();
		if(!$is_owner) {
			return new JsonResponse([
				'success' => FALSE,
				'msg' => 'You are not allowed to upgrade this deck, you are not the owner.'
			]);
		}

		$meta = \App\Util\LegacyFilter::sanitizeString($request->get('meta', ""), false);
		$meta_json = "";
		if ($meta){
			// if meta is set, we only allow valid json
			try {
				$meta_json = json_decode($meta);
			} catch (Exception $e){
				$meta_json = "";
			}
			if (!$meta_json){
				$meta_json = "";
			}
		}

		$slots = [];
		$ignored = [];
		foreach ($deck->getSlots() as $slot) {
			$slots[$slot->getCard()->getCode()] = $slot->getQuantity();
			if ($slot->getIgnoreDeckLimit()){
				$ignored[$slot->getCard()->getCode()] = $slot->getIgnoreDeckLimit();
			}
		}
		$sideSlots = [];
		foreach ($deck->getSideSlots() as $slot) {
			$sideSlots[$slot->getCard()->getCode()] = $slot->getQuantity();
		}

		if ($request->get('exiles')){
			$exiles = \App\Util\LegacyFilter::sanitizeArray(explode(',', $request->get('exiles')));
		} else {
			$exiles = false;
		}
		$filtered_exiles = [];
		$filtered_exile_cards = [];
		$exile_counts=[];
		if ($exiles) {
			foreach ($exiles as $exile) {
				$exile_card = $em->getRepository(\App\Entity\Card::class)->findOneBy(array("code" => $exile));
				// Validate that the exile card code is valid and is exilable.
				if ($exile_card) {
					$filtered_exile_cards[] = $exile_card;
					$filtered_exiles[] = $exile_card->getCode();

					// Keep track of total count of each exile card.
					if (!isset($exile_counts[$exile_card->getCode()])) {
						$exile_counts[$exile_card->getCode()] = 0;
					}
					$exile_counts[$exile_card->getCode()] = $exile_counts[$exile_card->getCode()] + 1;

					// Check if the deck contains enough cards to exile, so we don't 'over' exile.
					$slot_count = isset($slots[$exile_card->getCode()]) ? $slots[$exile_card->getCode()] : 0;
					if ($slot_count < $exile_counts[$exile_card->getCode()]) {
						return new JsonResponse([
							'success' => FALSE,
							'msg' => 'Not enough count to exile: '.$exile
						]);
					}
				} else {
					return new JsonResponse([
						'success' => FALSE,
						'msg' => 'Invalid exile card: '.$exile
					]);
				}
			}
		}

		// Read the XP for the upgrade.
		$xp = filter_var($request->get('xp'), FILTER_SANITIZE_NUMBER_INT);

		// Account for any carryover XP from the previous deck (old - spent).
		if ($deck->getXp()){
			$xp += $deck->getXp();
		}
		if ($deck->getXpSpent()){
			$xp -= $deck->getXpSpent();
		}

		// No decklist_id parameter, used when cloning/copying decks.
		$decklist_id = null;

		// Create and save a new deck.
		$newDeck = new Deck();
		$this->get('decks')->saveDeck(
			$this->getUser(),
			$newDeck,
			$decklist_id,
			$deck->getName(),
			$deck->getCharacter(),
			$deck->getDescriptionMd(),
			$meta_json ? $meta : $deck->getMeta(),
			$deck->getTags(),
			$slots,
			null, // no source deck, we want it to be new.
			$deck->getProblem(),
			$ignored,
			$sideSlots
		);
		if ($deck->getTaboo()) {
			$newDeck->setTaboo($deck->getTaboo());
		}
		if ($filtered_exiles) {
			// Set exiled cards if there were any sent in the request.
			$newDeck->setExiles(implode(",",$filtered_exiles));
		}

		// Upgrade action takes care of setting XP, removing exiles, and linking
		// the deck to the previous incarnation (and managing upgrades).
		$this->get('decks')->upgradeDeck(
			$newDeck,
			$xp,
			$deck,
			$deck->getUpgrades(),
			$filtered_exile_cards
		);

		// Send changes back to the database.
		$em->flush();

		// Return the new deck id.
		return new JsonResponse([
			'success' => TRUE,
			'msg' => $newDeck->getId(),
		]);
	}

    /**
     * Delete One Deck
     *
     * Delete the latest or all versions of a Deck of the authenticated user.
     * @param int     $id
     * @param Request $request
     * @return JsonResponse
     */
    #[OA\Tag(name: 'Deck')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, description: 'The numeric identifier of the Deck to delete.', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'all', in: 'query', required: false, description: 'Delete all versions of deck.', schema: new OA\Schema(type: 'boolean'))]
    #[OA\Response(response: 200, description: 'Success')]
    public function deleteDeckAction($id, Request $request)
    {
        $em = $this->getDoctrine()->getManager();
        if (!$id) {
            return new JsonResponse([
                'success' => false,
                'msg'     => 'The ID of deck is required.'
            ], 400);
        }
        // A deck ID was provided, so we lookup the deck that is being modified.
        /* @var $deck Deck */
        $deck = $this->getDoctrine()->getRepository(\App\Entity\Deck::class)->find($id);
        if (!$deck) {
            return new JsonResponse([
                'success' => false,
                'msg' => 'The deck could not be found'
            ], 404);
        }

        if ($deck->getUser()->getId() !== $this->getUser()->getId()) {
            return new JsonResponse([
                'success' => false,
                'msg'     => 'You are not allowed to delete this deck, you are not the owner.'
            ], 401);
        }

        if ($deck->getNextDeck()) {
            return new JsonResponse([
                'success' => false,
                'msg'     => 'You can only delete the latest deck.'
            ], 401);
        }

        $all = $request->query->has('all');

        $this->deleteDeck($deck, $all);
        $em->flush();

        return new JsonResponse([
            'success' => true
        ]);
    }

	/**
	 * Save One Deck
	 *
	 * Save one Deck of the authenticated user. The parameters are the same as in the response to the load method, but only a few are writable.
	 * So you can parse the result from the load, change a few values, then send the object as the param of an ajax request.
	 * If successful, id of Deck is in the msg
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Deck')]
	#[OA\Parameter(name: 'id', in: 'path', required: true, description: 'The numeric identifier of the Deck to update.', schema: new OA\Schema(type: 'integer'))]
	#[OA\RequestBody(content: new OA\MediaType(mediaType: 'application/x-www-form-urlencoded', schema: new OA\Schema(required: ['slots', 'problem'], properties: [new OA\Property(property: 'name', type: 'string', description: 'Name of the Deck if a change is needed.'), new OA\Property(property: 'decklist_id', type: 'integer', description: 'Identifier of the Decklist from which the Deck is copied'), new OA\Property(property: 'description_md', type: 'string', description: 'Description of the Decklist in Markdown'), new OA\Property(property: 'tags', type: 'string', description: 'Space-separated list of tags'), new OA\Property(property: 'slots', type: 'string', description: 'Content of the Decklist as a JSON object'), new OA\Property(property: 'problem', type: 'string', description: 'A short code description of the problem with the provided slots, if one exists. Must be one of: too_few_cards,too_many_cards,too_many_copies,invalid_cards,deck_options_limit,investigator'), new OA\Property(property: 'taboo', type: 'integer', description: 'Taboo set this deck conforms to'), new OA\Property(property: 'meta', type: 'string', description: 'JSON formatted meta data')])))]
	#[OA\Response(response: 200, description: 'Success')]
	public function saveDeckAction($id, Request $request)
	{
		/* @var $deck Deck */
		$em = $this->getDoctrine()->getManager();

		if(!$id) {
			return new JsonResponse([
				'success' => FALSE,
				'msg' => 'id of deck is required.'
			]);
		}

		// A deck ID was provided, so we lookup the deck that is being modified.
		$deck = $this->getDoctrine()->getRepository(\App\Entity\Deck::class)->find($id);
		if (!$deck) {
			return new JsonResponse([
				'success' => FALSE,
				'msg' => 'The deck could not be found'
			], 404);
		}
		if($deck->getUser()->getId() !== $this->getUser()->getId()) {
			return new JsonResponse([
				'success' => FALSE,
				'msg' => 'You are not allowed to edit this deck, you are not the owner.'
			]);
		}
		if ($deck->getNextDeck()) {
			return new JsonResponse([
				'success' => FALSE,
				'msg' => 'Deck is locked.'
			]);
		}

		// Don't allow investigator to be changed when 'editing' a deck.
		// Seems unnecessary and is bound to break something.
		$investigator = $deck->getCharacter();
		if (!$investigator) {
			return new JsonResponse([
				'success' => FALSE,
				'msg' => "Investigator code invalid"
			]);
		}

		$meta = \App\Util\LegacyFilter::sanitizeString($request->get('meta', ""), false);
		$meta_json = "";
		if ($meta){
			// if meta is set, we only allow valid json
			try {
				$meta_json = json_decode($meta);
			} catch (Exception $e){
				$meta_json = "";
			}
			if (!$meta_json){
				$meta_json = "";
			}
		}

		// Slots is the one required parameter.
		$slots = (array) json_decode($request->get('slots'));
		if (!count($slots)) {
			return new JsonResponse([
					'success' => FALSE,
					'msg' => "Slots missing"
			]);
		}

		foreach($slots as $card_code => $qty) {
			// type-juggling means codes that don't start with 0 become integers.
			if((!is_string($card_code) && !is_integer($card_code)) || !is_integer($qty)) {
				return new JsonResponse([
						'success' => FALSE,
						'msg' => "Slots invalid"
				]);
			}
		}



		$sideSlots = false;
		if($request->get('side')) {
			$sideSlots = (array) json_decode($request->get('side'));
			if (count($sideSlots)) {
				foreach($sideSlots as $card_code => $qty) {
					// type-juggling means codes that don't start with 0 become integers.
					if((!is_string($card_code) && !is_integer($card_code)) || !is_integer($qty)) {
						return new JsonResponse([
								'success' => FALSE,
								'msg' => "Side Slots invalid"
						]);
					}
				}
			}
		}

		$ignored = false;
		if ($request->get('ignored')){
			$ignored_array = (array) json_decode($request->get('ignored'));
			if (count($ignored_array)) {
				$ignored = $ignored_array;
				foreach($ignored as $card_code => $qty) {
					// type-juggling means codes that don't start with 0 become integers.
					if((!is_string($card_code) && !is_integer($card_code)) || !is_integer($qty)) {
						return new JsonResponse([
								'success' => FALSE,
								'msg' => "Ignored slots invalid"
						]);
					}
				}
			}
		}

		// We expect all requests to include problem.
		$problem = \App\Util\LegacyFilter::sanitizeString($request->get('problem'), false);
		if (!empty($problem) && !in_array($problem, [
			'too_few_cards',
			'too_many_cards',
			'too_many_copies',
			'invalid_cards',
			'deck_options_limit',
			'investigator'], true)) {
			return new JsonResponse([
					'success' => FALSE,
					'msg' => "Invalid problem"
			]);
		}

		$taboo = filter_var($request->get('taboo', 0), FILTER_SANITIZE_NUMBER_INT);
		if ($taboo){
			$taboo = $em->getRepository(\App\Entity\Taboo::class)->find($taboo);
		}
		if (!$taboo){
			$taboo = null;
		}

		$name = \App\Util\LegacyFilter::sanitizeString($request->get('name'), false);
		if(!$name) {
			if ($deck->getName()) {
				$name = $deck->getName();
			} else {
				return new JsonResponse([
						'success' => FALSE,
						'msg' => "Name missing"
				]);
			}
		}

		$decklist_id = filter_var($request->get('decklist_id'), FILTER_SANITIZE_NUMBER_INT);
		if (!$decklist_id && $deck->getParent()) {
			// Don't override the parent if this deck was copied and a param was not specified.
			$decklist_id = $deck->getParent();
		}

		$description = trim($request->get('description_md'));
		if (!$description && $deck->getDescriptionMd()) {
			// Leave description alone if it was not specified (or was blank?).
			$description = $deck->getDescriptionMd();
		}

		$tags = \App\Util\LegacyFilter::sanitizeString($request->get('tags'), false);
		if (!$tags && $deck->getTags()) {
			// Leave tags alone if they were blank.
			$tags = $deck->getTags();
		}

		// Save the deck.
		if ($meta_json) {
			$deck->setMeta($meta);
		}
		$this->get('decks')->saveDeck($this->getUser(), $deck, $decklist_id, $name, $investigator, $description, $meta_json ? $meta : $deck->getMeta(), $tags, $slots, $deck , $problem, $ignored, $sideSlots);
		$deck->setTaboo($taboo);

		// xp_spent is only read/set if there was a previousDeck.
		if ($deck->getPreviousDeck()) {
			if ($request->get('xp_spent') !== null) {
				$xp_spent = filter_var($request->get('xp_spent'), FILTER_SANITIZE_NUMBER_INT);
				$deck->setXpSpent($xp_spent);
			}
			if ($request->get('xp_adjustment') !== null) {
				$xp_adjustment = filter_var($request->get('xp_adjustment'), FILTER_SANITIZE_NUMBER_INT);
				$deck->setXpAdjustment($xp_adjustment);
			}
		}

		// Actually flush the database edits.
		$em->flush();

		return new JsonResponse([
				'success' => TRUE,
				'msg' => $deck->getId()
		]);
	}

	/**
	 * Publish One Deck
	 *
	 * Try to publish one Deck of the authenticated user
	 * If publication is successful, update the version of the deck and return the id of the decklist
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Deck')]
	#[OA\Parameter(name: 'id', in: 'path', required: true, description: 'The numeric identifier of the Deck to publish', schema: new OA\Schema(type: 'integer'))]
	#[OA\RequestBody(content: new OA\MediaType(mediaType: 'application/x-www-form-urlencoded', schema: new OA\Schema(required: [], properties: [new OA\Property(property: 'description_md', type: 'string', description: 'Description of the Decklist in Markdown'), new OA\Property(property: 'tournament_id', type: 'integer', description: 'Identifier of the Tournament type of the Decklist'), new OA\Property(property: 'precedent_id', type: 'integer', description: 'Identifier of the Predecessor of the Decklist')])))]
	#[OA\Response(response: 200, description: 'Success')]
	public function publishDeckAction($id, Request $request)
	{
		/* @var $deck Deck */
		$deck = $this->getDoctrine()->getRepository(\App\Entity\Deck::class)->find($id);
		if (!$deck) {
			throw $this->createNotFoundException('Deck not found.');
		}
		if ($this->getUser()->getId() !== $deck->getUser()->getId()) {
			throw $this->createAccessDeniedException("Access denied to this object.");
		}

		$name = \App\Util\LegacyFilter::sanitizeString($request->request->get('name'), false);
		$descriptionMd = trim($request->request->get('description_md'));
		if (!$descriptionMd || strlen($descriptionMd) < 50){
			// description too short
			return new JsonResponse([
				'success' => FALSE,
				'msg' => "Description too short"
			]);
		}
		$tournament_id = intval(filter_var($request->request->get('tournament_id'), FILTER_SANITIZE_NUMBER_INT));
		$tournament = $this->getDoctrine()->getManager()->getRepository(\App\Entity\Tournament::class)->find($tournament_id);

		$precedent_id = trim($request->request->get('precedent'));
		if(!preg_match('/^\d+$/', $precedent_id))
		{
			// route decklist_detail hard-coded
			if(preg_match('/view\/(\d+)/', $precedent_id, $matches))
			{
				$precedent_id = $matches[1];
			}
			else
			{
				$precedent_id = null;
			}
		}
		$precedent = $precedent_id ? $this->getDoctrine()->getManager()->getRepository(\App\Entity\Decklist::class)->find($precedent_id) : null;

        try
        {
        	$decklist = $this->get('decklist_factory')->createDecklistFromDeck($deck, $name, $descriptionMd);
        }
        catch(\Exception $e)
        {
        	return new JsonResponse([
        			'success' => FALSE,
        			'msg' => $e->getMessage()
        	]);
        }

        $decklist->setTournament($tournament);
        $decklist->setPrecedent($precedent);
        $this->getDoctrine()->getManager()->persist($decklist);
        $this->getDoctrine()->getManager()->flush();

        return new JsonResponse([
        		'success' => TRUE,
        		'msg' => $decklist->getId()
        ]);
    }

    /**
     * Delete Deck
     *
     * Recursive method to delete previous
     * versions of a deck
     *
     * @param Deck $deck
     * @param bool $recursive
     */
    private function deleteDeck(Deck $deck, $recursive = false)
    {
        $em = $this->getDoctrine()->getManager();
        $previousDeck = $deck->getPreviousDeck();
        if ($previousDeck) {
            $previousDeck->setNextDeck(null);
            $deck->setPreviousDeck(null);
        }

        foreach ($deck->getChildren() as $decklist) {
            $decklist->setParent(null);
        }

        // One version per flush, newest first. deck.previous_deck is ON DELETE
        // CASCADE, and ORM 3 skips the unlinking UPDATE of entities it deletes,
        // so removing several versions in one flush could make MySQL delete a
        // deck before its slots.
        $em->remove($deck);
        $em->flush();

        if ($recursive && $previousDeck) {
            $this->deleteDeck($previousDeck, $recursive);
        }
    }

    /**
     * All the Collections
     *
     * Get the list of all the Collections of the authenticated user
     * @return Response
     */
    #[OA\Tag(name: 'Collection')]
    #[OA\Response(response: 200, description: 'Success')]
    public function listCollectionAction()
    {
        $collection = null;
        if ($owned_packs = $this->getUser()->getOwnedPacks()) {
            $collection = explode(',', $owned_packs);
        }

        return new JsonResponse($collection);
    }

    /**
     * Update the list of Collections
     *
     * Update the list of Collections of the authenticated user
     * @param Request $request
     * @return Response
     */
    #[OA\Tag(name: 'Collection')]
    #[OA\RequestBody(content: new OA\MediaType(mediaType: 'application/x-www-form-urlencoded', schema: new OA\Schema(required: ['collection'], properties: [new OA\Property(property: 'collection', type: 'string', description: 'Comma separated list of collection pack ids')])))]
    #[OA\Response(response: 200, description: 'Success')]
    public function updateCollectionAction(Request $request)
    {
        $success = false;

        $collection = (array) json_decode($request->get('collection'));

        if (!count($collection)) {
            return new JsonResponse([
                'success' => $success,
                'msg'     => 'Collection parameter must be a JSON object of pack ids.'
            ]);
        }

        $collection = implode(',', $collection);

        if (preg_match('/[^0-9\-,]/', $collection)) {
            return new JsonResponse([
                'success' => $success,
                'msg'     => 'Invalid pack selection.'
            ]);
        }

        $em = $this->getDoctrine()->getManager();
        $user = $this->getUser();
        $user->setOwnedPacks($collection);
        $em->persist($user);
        $em->flush();

        return new JsonResponse(['success' => true]);
    }
}
