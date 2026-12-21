<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Keeps the 401 answers of the OAuth2 API in the format the 3.4 site
 * (FOSOAuthServerBundle) used, so apps that read the error keep working.
 * league's authenticator answers in plain text and cannot be extended.
 */
#[AsEventListener(event: ResponseEvent::class, priority: -10)]
final class OAuth2ErrorResponseListener
{
    public function __invoke(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();
        if (!$event->isMainRequest()
            || $response->getStatusCode() !== 401
            || !str_starts_with($request->getPathInfo(), '/api/oauth2')
            || str_contains((string) $response->headers->get('Content-Type'), 'json')) {
            return;
        }

        // Transition from the 3.4 site: a token it issued (no dots; league's
        // tokens are JWTs) on GET /decks gets a plain-text 401. An app read
        // the JSON error there as an empty deck list instead of asking the
        // user to authorize again. Remove once the old tokens have expired.
        $authorization = (string) $request->headers->get('Authorization', '');
        if ('/api/oauth2/decks' === $request->getPathInfo()
            && str_starts_with($authorization, 'Bearer ')
            && !str_contains(substr($authorization, 7), '.')) {
            $event->setResponse(new Response('The access token provided is invalid.', 401, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'WWW-Authenticate' => 'Bearer realm="Service", error="invalid_grant", error_description="The access token provided is invalid."',
                'Cache-Control' => 'no-store, private',
                'Access-Control-Allow-Origin' => '*',
            ]));

            return;
        }

        if ($request->headers->has('Authorization')) {
            [$error, $description] = ['invalid_grant', 'The access token provided is invalid.'];
        } else {
            [$error, $description] = ['access_denied', 'OAuth2 authentication required'];
        }

        $event->setResponse(new JsonResponse(
            ['error' => $error, 'error_description' => $description],
            401,
            [
                'WWW-Authenticate' => sprintf('Bearer realm="Service", error="%s", error_description="%s"', $error, $description),
                'Cache-Control' => 'no-store, private',
                'Access-Control-Allow-Origin' => '*',
            ],
        ));
    }
}
