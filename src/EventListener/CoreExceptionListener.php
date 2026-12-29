<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * AJAX requests get errors as JSON {success: false, message} instead of an HTML page.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, method: 'onCoreException', priority: 1000)]
class CoreExceptionListener
{
	public function onCoreException(ExceptionEvent $event): void
	{
		$exception = $event->getThrowable();
		$request = $event->getRequest();
		if (! $request->isXmlHttpRequest()) {
			return;
		}
		$statusCode = $exception->getCode();
		if (!array_key_exists($statusCode, Response::$statusTexts)) {
			$statusCode = 500;
		}
		$content = [
				'success' => false,
				'message' => $exception->getMessage()
		];
		$response = new JsonResponse($content, $statusCode, array('Content-Type' => 'application/json'));
		$event->setResponse($response);
	}
}
