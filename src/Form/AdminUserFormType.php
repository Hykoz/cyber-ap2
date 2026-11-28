<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdminUserFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, ['label' => 'Email'])
            ->add('nom', TextType::class, ['label' => 'Nom'])
            ->add('prenom', TextType::class, ['label' => 'Prénom'])
            ->add('adresse', TextType::class, ['label' => 'Adresse'])
            ->add('ville', TextType::class, ['label' => 'Ville'])
            ->add('codePostal', TextType::class, ['label' => 'Code postal'])
            ->add('role', ChoiceType::class, [
                'label' => 'Rôle',
                // the role is stored in User::$roles by the controller
                'mapped' => false,
                'choices' => [
                    'Utilisateur' => 'ROLE_USER',
                    'Modérateur' => 'ROLE_MOD',
                    'Administrateur' => 'ROLE_ADMIN',
                ],
                'data' => $options['current_role'],
                // an admin cannot change his own role (he could lock himself out)
                'disabled' => $options['role_disabled'],
            ])
        ;

        // the password is only asked when the account is created
        if ($options['with_password']) {
            $builder->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'first_options' => [
                    'label' => 'Mot de passe',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'second_options' => [
                    'label' => 'Confirmer le mot de passe',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'invalid_message' => 'Les mots de passe ne correspondent pas.',
                'constraints' => PasswordRules::constraints(),
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'with_password' => true,
            'current_role' => 'ROLE_USER',
            'role_disabled' => false,
        ]);
        $resolver->setAllowedTypes('with_password', 'bool');
        $resolver->setAllowedTypes('role_disabled', 'bool');
        $resolver->setAllowedValues('current_role', ['ROLE_USER', 'ROLE_MOD', 'ROLE_ADMIN']);
    }
}
