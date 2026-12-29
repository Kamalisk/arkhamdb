<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * FOSOAuthServerBundle also accepted the access token as an access_token
 * parameter in the query string or form body. league's authenticator only
 * reads the Authorization: Bearer header, so for /api/oauth2 requests
 * without a Bearer token the parameter is copied there (replacing any
 * other Authorization header, such as Basic auth on staging). Runs before
 * the firewall (priority 8).
 */
#[AsEventListener(KernelEvents::REQUEST, priority: 30)]
class OAuthAccessTokenParamListener
{
    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest()
            || !str_starts_with($request->getPathInfo(), '/api/oauth2')
            || str_starts_with((string) $request->headers->get('Authorization', ''), 'Bearer ')) {
            return;
        }

        $token = $request->query->get('access_token') ?? $request->request->get('access_token');
        if (is_string($token) && '' !== $token) {
            $request->headers->set('Authorization', 'Bearer '.$token);
        }
    }
}
