<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * FOSOAuthServerBundle also accepted token requests as GET with the
 * parameters in the query string. league/oauth2-server only reads the
 * POST body, so for GET /oauth/v2/token the query is copied there.
 */
#[AsEventListener(KernelEvents::REQUEST, priority: 30)]
class OAuthTokenGetListener
{
    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if ($event->isMainRequest() && $request->isMethod('GET') && '/oauth/v2/token' === $request->getPathInfo()) {
            $request->request->add($request->query->all());
        }
    }
}
