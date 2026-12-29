<?php

namespace App\Routing;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Generates a URL for one language subdomain: es.arkhamdb.com, de.arkhamdb.com, ...
 * The default locale uses the bare host (arkhamdb.com). Replaces what
 * JMSI18nRoutingBundle's "hosts" strategy did when `_locale` was passed to the router.
 * LocalePrefixListener does the reverse: it reads the locale from the host.
 *
 * The base host is the current host with any locale label removed, so this works
 * on arkhamdb.com, on a staging host such as staging.example.com, and in the console (DEFAULT_URI).
 */
class LocaleUrlGenerator
{
	public function __construct(
		private UrlGeneratorInterface $router,
		#[Autowire('%supported_locales%')] private array $locales,
		#[Autowire('%default_locale%')] private string $defaultLocale,
	) {
	}

	public function hostFor(string $locale): string
	{
		$labels = explode('.', $this->router->getContext()->getHost());
		if (count($labels) >= 3 && in_array($labels[0], $this->locales, true)) {
			array_shift($labels);
		}
		$base = implode('.', $labels);

		return $locale === $this->defaultLocale ? $base : $locale.'.'.$base;
	}

	/**
	 * Same as UrlGenerator::generate(), but for the given locale's host. Returns a
	 * path when that is the current host and $absolute is false, else a full URL.
	 */
	public function generate(string $route, array $parameters, string $locale, bool $absolute = false): string
	{
		unset($parameters['_locale']);
		$context = $this->router->getContext();
		$host = in_array($locale, $this->locales, true) ? $this->hostFor($locale) : $context->getHost();

		if ($host === $context->getHost()) {
			return $this->router->generate($route, $parameters, $absolute ? UrlGeneratorInterface::ABSOLUTE_URL : UrlGeneratorInterface::ABSOLUTE_PATH);
		}

		$currentHost = $context->getHost();
		$context->setHost($host);
		try {
			return $this->router->generate($route, $parameters, UrlGeneratorInterface::ABSOLUTE_URL);
		} finally {
			$context->setHost($currentHost);
		}
	}
}
