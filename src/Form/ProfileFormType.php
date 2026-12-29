<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Username/email form at /profile/edit, as FOSUser's ProfileFormType:
 * changes need the current password.
 */
class ProfileFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('username', TextType::class, ['label' => 'form.username'])
            ->add('email', EmailType::class, ['label' => 'form.email'])
            ->add('current_password', PasswordType::class, [
                'label' => 'form.current_password',
                'mapped' => false,
                'constraints' => [
                    new NotBlank(groups: ['Profile']),
                    new UserPassword(message: 'fos_user.current_password.invalid', groups: ['Profile']),
                ],
                'attr' => ['autocomplete' => 'current-password'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'translation_domain' => 'FOSUserBundle',
            'validation_groups' => ['Profile'],
            'csrf_token_id' => 'profile',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'fos_user_profile';
    }
}
