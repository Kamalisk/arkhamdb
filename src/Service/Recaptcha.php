<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Google reCAPTCHA v3 check for the registration and password reset forms.
 */
class Recaptcha
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        #[Autowire('%captcha%')] private string $secret,
    ) {
    }

    public function hasResponse(Request $request): bool
    {
        return (bool) $request->request->get('g-recaptcha-response');
    }

    /**
     * @param float|null $minScore reCAPTCHA v3 score the request must reach (registration uses 0.8)
     */
    public function isValid(Request $request, ?float $minScore = null): bool
    {
        $token = (string) $request->request->get('g-recaptcha-response');
        if ('' === $token) {
            return false;
        }

        try {
            $data = $this->httpClient->request('POST', 'https://www.google.com/recaptcha/api/siteverify', [
                'body' => ['secret' => $this->secret, 'response' => $token],
                'timeout' => 10,
            ])->toArray(false);
        } catch (\Throwable $e) {
            $this->logger->warning('reCAPTCHA check failed: {message}', ['message' => $e->getMessage()]);

            return false;
        }

        if (empty($data['success'])) {
            return false;
        }

        return null === $minScore || ($data['score'] ?? 0) >= $minScore;
    }
}
