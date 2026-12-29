<?php

namespace App\EventListener;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * For staging: delivers every email to MAILER_REDIRECT_TO instead of its real
 * recipients. The To/Cc headers stay as they were, so you can see who it was for;
 * the subject gets a "[staging]" prefix.
 *
 * With MAILER_REQUIRE_REDIRECT=1 and no MAILER_REDIRECT_TO, mail is dropped instead
 * of sent, so a staging site can't email real users by mistake.
 * Production sets neither variable, and this listener does nothing.
 */
#[AsEventListener(event: MessageEvent::class)]
class MailRedirectListener
{
	public function __construct(
		private LoggerInterface $logger,
		#[Autowire('%env(string:default::MAILER_REDIRECT_TO)%')] private string $redirectTo = '',
		#[Autowire('%env(bool:default::MAILER_REQUIRE_REDIRECT)%')] private bool $requireRedirect = false,
	) {
	}

	public function __invoke(MessageEvent $event): void
	{
		$redirectTo = trim($this->redirectTo);

		if ($redirectTo === '') {
			if ($this->requireRedirect) {
				$event->reject();
				$this->logger->warning('Email dropped: MAILER_REQUIRE_REDIRECT is on but MAILER_REDIRECT_TO is empty.');
			}
			return;
		}

		$original = array_map(fn (Address $a) => $a->getAddress(), $event->getEnvelope()->getRecipients());
		$event->setEnvelope(new Envelope($event->getEnvelope()->getSender(), [new Address($redirectTo)]));

		$message = $event->getMessage();
		if ($message instanceof Email) {
			$message->subject('[staging] '.$message->getSubject());
			$message->getHeaders()->addTextHeader('X-Original-Recipients', implode(', ', $original));
		}
	}
}
