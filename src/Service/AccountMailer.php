<?php

namespace App\Service;

use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;
use Twig\Environment;

/**
 * Account emails (registration confirmation, password reset). The
 * templates keep FOSUser's layout: blocks subject, body_text, body_html.
 */
class AccountMailer
{
    public function __construct(
        private MailerInterface $mailer,
        private Environment $twig,
        private VerifyEmailHelperInterface $verifyEmailHelper,
        #[Autowire('%email_sender_address%')] private string $senderAddress,
        #[Autowire('%email_sender_name%')] private string $senderName,
    ) {
    }

    public function sendConfirmationEmail(User $user): void
    {
        $signature = $this->verifyEmailHelper->generateSignature(
            'fos_user_registration_confirm',
            (string) $user->getId(),
            $user->getEmail(),
            ['id' => $user->getId()],
        );

        $this->send('Account/Registration/email.txt.twig', $user, [
            'user' => $user,
            'confirmationUrl' => $signature->getSignedUrl(),
        ]);
    }

    public function sendResettingEmail(User $user, string $confirmationUrl): void
    {
        $this->send('Account/Resetting/email.txt.twig', $user, [
            'user' => $user,
            'confirmationUrl' => $confirmationUrl,
        ]);
    }

    private function send(string $templateName, User $user, array $context): void
    {
        $template = $this->twig->load($templateName);
        $subject = trim($template->renderBlock('subject', $context));
        $text = $template->renderBlock('body_text', $context);
        $html = $template->hasBlock('body_html', $context) ? trim($template->renderBlock('body_html', $context)) : '';

        $email = (new Email())
            ->from(new Address($this->senderAddress, $this->senderName))
            ->to($user->getEmail())
            ->subject($subject)
            ->text($text);
        if ('' !== $html) {
            $email->html($html);
        }

        $this->mailer->send($email);
    }
}
