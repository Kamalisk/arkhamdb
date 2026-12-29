<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChangePasswordFormType;
use App\Form\ProfileFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * FOSUser's account pages under /profile: show, edit username/email,
 * change password. (The site's own profile page is /user/profile_edit.)
 */
class ProfileController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private TranslatorInterface $translator,
    ) {
    }

    public function showAction(): Response
    {
        return $this->render('Account/Profile/show.html.twig', ['user' => $this->requireUser()]);
    }

    public function editAction(Request $request): Response
    {
        $user = $this->requireUser();
        $form = $this->container->get('form.factory')->createNamed('fos_user_profile_form', ProfileFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', $this->translator->trans('profile.flash.updated', [], 'FOSUserBundle'));

            return $this->redirectToRoute('fos_user_profile_show');
        }
        if ($form->isSubmitted()) {
            // Don't keep the rejected username in the logged-in user.
            $this->em->refresh($user);
        }

        return $this->render('Account/Profile/edit.html.twig', ['form' => $form->createView()]);
    }

    public function changePasswordAction(Request $request, UserPasswordHasherInterface $passwordHasher): Response
    {
        $user = $this->requireUser();
        $form = $this->container->get('form.factory')->createNamed('fos_user_change_password_form', ChangePasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setPassword($passwordHasher->hashPassword($user, $form->get('plainPassword')->getData()));
            $user->setSalt(null);
            $this->em->flush();
            $this->addFlash('success', $this->translator->trans('change_password.flash.success', [], 'FOSUserBundle'));

            return $this->redirectToRoute('fos_user_profile_show');
        }

        return $this->render('Account/ChangePassword/change_password.html.twig', ['form' => $form->createView()]);
    }

    private function requireUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('This user does not have access to this section.');
        }

        return $user;
    }
}
