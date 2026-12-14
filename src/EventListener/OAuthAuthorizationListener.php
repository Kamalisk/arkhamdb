<?php

namespace App\EventListener;

use App\Entity\User;
use League\Bundle\OAuth2ServerBundle\Event\AuthorizationRequestResolveEvent;
use League\Bundle\OAuth2ServerBundle\OAuth2Events;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Environment;

/**
 * The "Grant access to your account?" page of the OAuth authorization flow
 * (/oauth/v2/auth), as on the 3.4 site: asked every time, Accept or Deny.
 */
#[AsEventListener(OAuth2Events::AUTHORIZATION_REQUEST_RESOLVE)]
class OAuthAuthorizationListener
{
    private const CSRF_ID = 'oauth_authorize';

    public function __construct(
        private RequestStack $requestStack,
        private CsrfTokenManagerInterface $csrfTokenManager,
        private Environment $twig,
    ) {
    }

    public function __invoke(AuthorizationRequestResolveEvent $event): void
    {
        $request = $this->requestStack->getCurrentRequest();
        $user = $event->getUser();
        if (null === $request || !$user instanceof User) {
            $event->resolveAuthorization(false);

            return;
        }

        $tokenValid = $this->csrfTokenManager->isTokenValid(new CsrfToken(self::CSRF_ID, (string) $request->request->get('_csrf_token')));
        if ($request->isMethod('POST') && $tokenValid) {
            if ($request->request->has('accepted')) {
                $event->resolveAuthorization(true);

                return;
            }
            if ($request->request->has('rejected')) {
                $event->resolveAuthorization(false);

                return;
            }
        }

        // The form posts back to the same URL: the OAuth parameters stay in the query string.
        $event->setResponse(new Response($this->twig->render('Account/OAuth/authorize.html.twig', [
            'client' => $event->getClient(),
            'csrf_token_id' => self::CSRF_ID,
        ])));
    }
}
