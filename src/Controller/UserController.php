<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;

class UserController extends BaseController
{

    /*
	 * displays details about a user and the list of decklists he published
	 */
    public function publicProfileAction ($user_id, $user_name, $page, Request $request)
    {
        $response = new Response();
        $response->setPublic();
        $response->setMaxAge($this->getParameter('cache_expiration'));

        /* @var $em \Doctrine\ORM\EntityManager */
        $em = $this->getDoctrine()->getManager();

        /* @var $user \App\Entity\User */
        $user = $em->getRepository(\App\Entity\User::class)->find($user_id);
        if (! $user)
            throw new NotFoundHttpException("No such user.");

        return $this->render('User/profile_public.html.twig', array(
                'user'=> $user
        ));
    }

    public function editProfileAction()
    {
    	$user = $this->getUser();

    	$factions = $this->getDoctrine()->getRepository(\App\Entity\Faction::class)->findAll();

    	return $this->render('User/profile_edit.html.twig', array(
    			'user'=> $user,
                'factions' => $factions
        ));
    }

    public function saveProfileAction(Request $request)
    {
    	/* @var $user \App\Entity\User */
    	$user = $this->getUser();
    	$request = $request;
    	$em = $this->getDoctrine()->getManager();

    	$username = \App\Util\LegacyFilter::sanitizeString($request->get('username'));
    	if($username !== $user->getUsername()) {
    	    $user_existing = $em->getRepository(\App\Entity\User::class)->findOneBy(array('username' => $username));

    	    if($user_existing) {

    	        $this->get('session')
    	        ->getFlashBag()
    	        ->set('error', "Username $username is already taken.");

    	        return $this->redirect($this->generateUrl('user_profile_edit'));
    	    }

    	    $user->setUsername($username);
    	}

    	$email = \App\Util\LegacyFilter::sanitizeString($request->get('email'));
    	if($email !== $user->getEmail()) {
    	    $user->setEmail($email);
    	}

    	$resume = \App\Util\LegacyFilter::sanitizeString($request->get('resume'));
    	$faction_code = \App\Util\LegacyFilter::sanitizeString($request->get('user_faction_code'));
    	$notifAuthor = $request->get('notif_author') ? TRUE : FALSE;
    	$notifCommenter = $request->get('notif_commenter') ? TRUE : FALSE;
    	$notifMention = $request->get('notif_mention') ? TRUE : FALSE;
    	$shareDecks = $request->get('share_decks') ? TRUE : FALSE;
			$taboo = $request->get('taboo') ? TRUE : FALSE;

    	$user->setColor($faction_code);
    	$user->setResume($resume);
    	$user->setIsNotifAuthor($notifAuthor);
    	$user->setIsNotifCommenter($notifCommenter);
    	$user->setIsNotifMention($notifMention);
    	$user->setIsShareDecks($shareDecks);
			$user->setIsTaboo($taboo);

    	$this->getDoctrine()->getManager()->flush();

        $this->get('session')
            ->getFlashBag()
            ->set('notice', "Successfully saved your profile.");

    	return $this->redirect($this->generateUrl('user_profile_edit'));
    }

    public function infoAction(Request $request)
    {
        $jsonp = $request->query->get('jsonp');

        $decklist_id = $request->query->get('decklist_id');
        $card_id = $request->query->get('card_id');

        $content = null;

        $securityContext = $this->get('security.authorization_checker');
        if ($securityContext->isGranted('IS_AUTHENTICATED_REMEMBERED'))
        {
        	$user = $this->getUser();
        	$user_id = $user->getId();

            $public_profile_url = $this->get('router')->generate('user_profile_public', array(
                    'user_id' => $user_id,
                    'user_name' => urlencode($user->getUsername())
            ));
            $content = array(
                    'public_profile_url' => $public_profile_url,
                    'id' => $user_id,
                    'name' => $user->getUsername(),
                    'faction' => $user->getColor(),
                    'donation' => $user->getDonation(),
                    'owned_packs' => $user->getOwnedPacks()
            );

            if(isset($decklist_id)) {
              /* @var $em \Doctrine\ORM\EntityManager */
              $em = $this->getDoctrine()->getManager();
              /* @var $decklist \App\Entity\Decklist */
              $decklist = $em->getRepository(\App\Entity\Decklist::class)->find($decklist_id);

							if ($decklist) {
			    				$decklist_id = $decklist->getId();

			    				$dbh = $this->getDoctrine()->getConnection();

			    			    $content['is_liked'] = (boolean) $dbh->executeQuery("SELECT
			        				count(*)
			        				from decklist d
			        				join vote v on v.decklist_id=d.id
			        				where v.user_id=?
			        				and d.id=?", array($user_id, $decklist_id))->fetchOne();

			    			    $content['is_favorite'] = (boolean) $dbh->executeQuery("SELECT
			        				count(*)
			        				from decklist d
			        				join favorite f on f.decklist_id=d.id
			        				where f.user_id=?
			        				and d.id=?", array($user_id, $decklist_id))->fetchOne();

			    			    $content['is_author'] = ($user_id == $decklist->getUser()->getId());

			    			    $content['can_delete'] = ($decklist->getNbcomments() == 0) && ($decklist->getNbfavorites() == 0) && ($decklist->getnbVotes() == 0);
							}
            }

            if(isset($card_id)) {
                /* @var $em \Doctrine\ORM\EntityManager */
                $em = $this->getDoctrine()->getManager();
                /* @var $card \App\Entity\Card */
                $card = $em->getRepository(\App\Entity\Card::class)->find($card_id);

                if($card) {
                		if ($user->getFaq()){
                			$content['can_faq'] = true;
                		}
                    $reviews = $card->getReviews();
                    /* @var $review \App\Entity\Review */
                    foreach($reviews as $review) {
                    		if ($review->getFaq()){
                    			// if the user has faq access set the faq id
                    			if($user->getFaq()) {
                    				$content['faq_id'] = $review->getId();
	                          $content['faq_text'] = $review->getTextMd();
                    			}
                    		} else {
                    			if($review->getUser()->getId() === $user->getId()) {
                    				$content['review_id'] = $review->getId();
	                          $content['review_text'] = $review->getTextMd();
                    			}
                    		}
                    }
                }
            }
        }
        $content = json_encode($content);

        $response = new Response();
        $response->setPrivate();
        if(isset($jsonp))
        {
            $content = "$jsonp($content)";
            $response->headers->set('Content-Type', 'application/javascript');
        } else
        {
            $response->headers->set('Content-Type', 'application/json');
        }
        $response->setContent($content);

        return $response;

    }

    /** "Never got the registration email?" link on the login page. */
    public function remindAction(Request $request, $username, \App\Repository\UserRepository $users, \App\Service\AccountMailer $mailer)
    {
    	$user = $users->findOneByUsername((string) $username);
    	if(!$user) {
    		throw new NotFoundHttpException("Cannot find user from username [$username]");
    	}
    	if($user->isEnabled() || !$user->getConfirmationToken()) {
    		return $this->render('User/remind-no-token.html.twig');
    	}

    	$mailer->sendConfirmationEmail($user);

    	$request->getSession()->set('fos_user_send_confirmation_email/email', $user->getEmail());

    	return $this->redirectToRoute('fos_user_registration_check_email');
    }

}
