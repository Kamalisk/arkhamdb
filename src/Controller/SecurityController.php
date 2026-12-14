<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Login pages. Symfony's form_login authenticator handles the submitted
 * form (check paths) and the logout; see config/packages/security.yaml.
 */
class SecurityController extends AbstractController
{
    public function loginAction(AuthenticationUtils $authenticationUtils): Response
    {
        return $this->render('Account/Security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    /** Login page of the OAuth authorization flow (separate firewall). */
    public function oauthLoginAction(AuthenticationUtils $authenticationUtils): Response
    {
        return $this->render('Account/Security/oauth_login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    public function checkAction(): never
    {
        throw new \LogicException('The firewall handles the login form; check form_login in security.yaml.');
    }

    public function logoutAction(): never
    {
        throw new \LogicException('The firewall handles logout; check logout in security.yaml.');
    }
}
