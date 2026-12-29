<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Accepts OAuth requests the way FOSOAuthServerBundle did on the 3.4 site,
 * for the apps written against it:
 *
 * - Token requests as GET, with the parameters in the query string.
 *   league/oauth2-server only reads the POST body, so for GET
 *   /oauth/v2/token the query is copied there.
 * - PKCE parameters are ignored. Some app versions send a code_challenge
 *   when the user authorizes them but no code_verifier when they fetch the
 *   token, which league refuses. Both are dropped, because league also
 *   refuses a verifier without a challenge. Every client has a secret,
 *   which is still required.
 */
#[AsEventListener(KernelEvents::REQUEST, priority: 30)]
class OAuthTokenGetListener
{
    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $path = $request->getPathInfo();

        if ('/oauth/v2/auth' === $path) {
            $request->query->remove('code_challenge');
            $request->query->remove('code_challenge_method');
        } elseif ('/oauth/v2/token' === $path) {
            if ($request->isMethod('GET')) {
                $request->request->add($request->query->all());
            }
            $request->request->remove('code_verifier');
        }
    }
}
