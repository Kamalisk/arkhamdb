<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The address the OAuth login form posts to. In-app browsers sometimes
 * reopen it with a GET, which used to be a 500.
 */
final class OAuthLoginCheckTest extends KernelTestCase
{
    private function request(string $method): Response
    {
        return self::bootKernel()->handle(Request::create('https://localhost/oauth/v2/auth_login_check', $method));
    }

    public function testGetRedirectsToTheLoginPage(): void
    {
        $response = $this->request('GET');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/oauth/v2/auth_login', $response->headers->get('Location'));
    }

    /** A POST without the form fields is refused by form_login, not redirected by the controller. */
    public function testPostIsHandledByTheFirewall(): void
    {
        $this->assertSame(400, $this->request('POST')->getStatusCode());
    }
}
