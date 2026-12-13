<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use App\Service\AccountMailer;
use App\Service\Recaptcha;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Util\TargetPathTrait;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Registration with email confirmation, as FOSUser did it: the account
 * stays disabled until the link in the email is followed, which enables it
 * and logs the user in. The link is signed (verify-email-bundle).
 *
 * user.confirmation_token is set while the email is unconfirmed; the
 * "resend the email" link (UserController::remindAction) and app:resend
 * use it to find those accounts.
 */
class RegistrationController extends AbstractController
{
    use TargetPathTrait;

    private const SESSION_EMAIL = 'fos_user_send_confirmation_email/email';

    public function __construct(
        private EntityManagerInterface $em,
        private UserRepository $users,
        private AccountMailer $mailer,
        private Recaptcha $recaptcha,
        private TranslatorInterface $translator,
    ) {
    }

    public function registerAction(Request $request, UserPasswordHasherInterface $passwordHasher): Response
    {
        $user = new User();
        $form = $this->container->get('form.factory')->createNamed('fos_user_registration_form', RegistrationFormType::class, $user);

        // Kept from the 3.4 site: silently refuse odd usernames.
        $submitted = $request->request->all()['fos_user_registration_form'] ?? null;
        if (is_array($submitted) && is_string($submitted['username'] ?? null)) {
            if (preg_match('/[ |\\\\\/:@<>]/m', $submitted['username'])
                || preg_match_all('/[A-Z]/', $submitted['username']) > 3) {
                return $this->redirectToRoute('fos_user_registration_register');
            }
        }

        // Without a reCAPTCHA response (first visit) just show the form.
        if (!$this->recaptcha->hasResponse($request)) {
            return $this->render('Account/Registration/register.html.twig', ['form' => $form->createView()]);
        }
        if (!$this->recaptcha->isValid($request, 0.8)) {
            return $this->redirectToRoute('fos_user_registration_register');
        }

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $user->setPassword($passwordHasher->hashPassword($user, $form->get('plainPassword')->getData()));
            $user->setEnabled(false);
            $user->setConfirmationToken(rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='));
            $this->em->persist($user);
            $this->em->flush();

            $this->mailer->sendConfirmationEmail($user);
            $request->getSession()->set(self::SESSION_EMAIL, $user->getEmail());

            return $this->redirectToRoute('fos_user_registration_check_email');
        }

        return $this->render('Account/Registration/register.html.twig', ['form' => $form->createView()]);
    }

    /** "An email has been sent to ..." page, after registering or asking for the email again. */
    public function checkEmailAction(Request $request): Response
    {
        $email = $request->getSession()->get(self::SESSION_EMAIL);
        $request->getSession()->remove(self::SESSION_EMAIL);

        $user = $email ? $this->users->findOneByEmail($email) : null;
        if (null === $user) {
            return $this->redirectToRoute('fos_user_security_login');
        }

        return $this->render('Account/Registration/check_email.html.twig', ['user' => $user]);
    }

    /** The link in the confirmation email. */
    public function confirmAction(Request $request, VerifyEmailHelperInterface $verifyEmailHelper, Security $security): Response
    {
        $user = $this->users->find((int) $request->query->get('id'));
        if (null === $user) {
            return $this->redirectToRoute('fos_user_security_login');
        }

        try {
            $verifyEmailHelper->validateEmailConfirmationFromRequest($request, (string) $user->getId(), $user->getEmail());
        } catch (VerifyEmailExceptionInterface $e) {
            $this->addFlash('danger', $this->translator->trans($e->getReason(), [], 'VerifyEmailBundle'));

            return $this->redirectToRoute('fos_user_security_login');
        }

        if (!$user->isEnabled()) {
            $user->setConfirmationToken(null);
            $user->setEnabled(true);
            $this->em->flush();
        }

        $security->login($user, 'form_login', 'main');

        return $this->redirectToRoute('fos_user_registration_confirmed');
    }

    /**
     * Confirmation links sent by the 3.4 site (/register/confirm/{token})
     * can't be checked any more. Logging in to an unconfirmed account
     * offers to send a new one.
     */
    public function legacyConfirmAction(): RedirectResponse
    {
        return $this->redirectToRoute('fos_user_security_login');
    }

    public function confirmedAction(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('This user does not have access to this section.');
        }

        return $this->render('Account/Registration/confirmed.html.twig', [
            'user' => $user,
            'targetUrl' => $this->getTargetPath($request->getSession(), 'main'),
        ]);
    }
}
