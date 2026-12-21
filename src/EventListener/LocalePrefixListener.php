<?php

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Sets the request locale from the language subdomain: es.arkhamdb.com -> es.
 * Replaces JMSI18nRoutingBundle's "hosts" strategy. Runs after the router (32)
 * and before Symfony's LocaleListener (16) / LocaleAwareListener (15), so the
 * translator and the Gedmo translatable listener get the same locale.
 * Other hosts (arkhamdb.com, staging.example.com, ...) keep the default locale.
 */
#[AsEventListener(event: KernelEvents::REQUEST, method: 'onKernelRequest', priority: 20)]
class LocalePrefixListener
{
	public function __construct(
		#[Autowire('%supported_locales%')] private array $locales,
	) {
	}

	public function onKernelRequest(RequestEvent $event): void
	{
		$request = $event->getRequest();
		$domainPieces = explode('.', $request->getHost());

		// es.arkhamdb.com, or es.staging.example.com on a staging host
		if (count($domainPieces) < 3) {
			return;
		}

		if (in_array($domainPieces[0], $this->locales, true)) {
			$request->setLocale($domainPieces[0]);
		}
	}
}
