<?php

namespace App\Twig;

use App\Routing\LocaleUrlGenerator;
use Twig\Attribute\AsTwigFunction;

class LocaleUrlExtension
{
	public function __construct(private LocaleUrlGenerator $generator)
	{
	}

	/** Path (or URL, on another host) of a route in another language. */
	#[AsTwigFunction('locale_path')]
	public function localePath(string $route, array $parameters, string $locale): string
	{
		return $this->generator->generate($route, $parameters, $locale);
	}

	/** Absolute URL of a route in another language. */
	#[AsTwigFunction('locale_url')]
	public function localeUrl(string $route, array $parameters, string $locale): string
	{
		return $this->generator->generate($route, $parameters, $locale, true);
	}
}
