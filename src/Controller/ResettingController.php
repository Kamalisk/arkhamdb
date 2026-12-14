<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ResettingFormType;
use App\Repository\UserRepository;
use App\Service\AccountMailer;
use App\Service\Recaptcha;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\Exception\TooManyPasswordRequestsException;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

/**
 * "Forgot your password?" pages, same routes and flow as FOSUser's:
 * request form, "check your email" page, and the link that sets a new
 * password, enables the account and logs the user in. Tokens, expiry and
 * throttling come from reset-password-bundle.
 */
class ResettingController extends AbstractController
{
    public function __construct(
        private ResetPasswordHelperInterface $resetPasswordHelper,
        private EntityManagerInterface $em,
        private TranslatorInterface $translator,
        #[Autowire('%reset_password_throttle_limit%')]
        private int $throttleLimit,
    ) {
    }

    public function requestAction(): Response
    {
        return $this->render('Account/Resetting/request.html.twig');
    }

    public function sendEmailAction(Request $request, Recaptcha $recaptcha, UserRepository $users, AccountMailer $mailer): Response
    {
        if (!$recaptcha->isValid($request)) {
            return $this->redirectToRoute('fos_user_resetting_request');
        }

        $username = (string) $request->request->get('username');
        $user = '' !== $username ? $users->findOneByUsernameOrEmail($username) : null;

        // Whether the account exists, or a link was sent recently, the page
        // that follows is the same, so it can't be used to find accounts.
        if (null !== $user) {
            try {
                $token = $this->resetPasswordHelper->generateResetToken($user);
                $mailer->sendResettingEmail($user, $this->generateUrl(
                    'fos_user_resetting_reset',
                    ['token' => $token->getToken()],
                    UrlGeneratorInterface::ABSOLUTE_URL,
                ));
            } catch (TooManyPasswordRequestsException) {
            }
        }

        return $this->redirectToRoute('fos_user_resetting_check_email', ['username' => $username]);
    }

    public function checkEmailAction(Request $request): Response
    {
        if ('' === (string) $request->query->get('username')) {
            return $this->redirectToRoute('fos_user_resetting_request');
        }

        return $this->render('Account/Resetting/check_email.html.twig', [
            'tokenLifetime' => (int) ceil($this->throttleLimit / 3600),
        ]);
    }

    public function resetAction(Request $request, string $token, UserPasswordHasherInterface $passwordHasher, Security $security): Response
    {
        try {
            /** @var User $user */
            $user = $this->resetPasswordHelper->validateTokenAndFetchUser($token);
        } catch (ResetPasswordExceptionInterface $e) {
            $this->addFlash('danger', $this->translator->trans($e->getReason(), [], 'ResetPasswordBundle'));

            return $this->redirectToRoute('fos_user_resetting_request');
        }

        $form = $this->container->get('form.factory')->createNamed('fos_user_resetting_form', ResettingFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->resetPasswordHelper->removeResetRequest($token);

            $user->setPassword($passwordHasher->hashPassword($user, $form->get('plainPassword')->getData()));
            $user->setSalt(null);
            // As FOSUser did: following the emailed link also confirms the email.
            $user->setConfirmationToken(null);
            $user->setPasswordRequestedAt(null);
            $user->setEnabled(true);
            $this->em->flush();

            $security->login($user, 'form_login', 'main');

            return $this->redirectToRoute('fos_user_profile_show');
        }

        return $this->render('Account/Resetting/reset.html.twig', [
            'token' => $token,
            'form' => $form->createView(),
        ]);
    }
}
