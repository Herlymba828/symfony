<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

/**
 * Formulaire de gestion des utilisateurs.
 *
 * Utilisé pour créer et modifier les utilisateurs.
 * Le champ password est optionnel en édition (ne le modifie que si rempli).
 * Les rôles sont sélectionnables via checkboxes.
 */
class UserType extends AbstractType
{
    /**
     * Définit les champs du formulaire.
     *
     * @param FormBuilderInterface $builder Constructeur de formulaire
     * @param array                $options Options du formulaire
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isNew = $options['is_new'] ?? false;

        $builder
            // Email (identifiant)
            ->add('email', EmailType::class, [
                'label' => 'Adresse email',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'user@example.com',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'L\'email est requis.']),
                    new Email(['message' => 'L\'email doit être valide.']),
                ],
            ])

            // Mot de passe (obligatoire pour création, optionnel pour édition)
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'first_options' => [
                    'label' => 'Mot de passe',
                    'attr' => [
                        'class' => 'form-control',
                        'placeholder' => 'Entrez un mot de passe',
                        'autocomplete' => 'new-password',
                    ],
                ],
                'second_options' => [
                    'label' => 'Confirmer le mot de passe',
                    'attr' => [
                        'class' => 'form-control',
                        'placeholder' => 'Confirmez le mot de passe',
                        'autocomplete' => 'new-password',
                    ],
                ],
                'invalid_message' => 'Les mots de passe doivent correspondre.',
                'mapped' => false, // Non mappé directement à l'entité
                'required' => $isNew, // Obligatoire pour création, optionnel pour édition
                'constraints' => $isNew ? [
                    new NotBlank(['message' => 'Le mot de passe est requis pour créer un utilisateur.']),
                    new Length(['min' => 8, 'max' => 128, 'minMessage' => 'Le mot de passe doit contenir au moins 8 caractères.']),
                ] : [],
            ])

            // Rôles (checkboxes)
            ->add('roles', ChoiceType::class, [
                'label' => 'Rôles',
                'choices' => [
                    'Administrateur (accès complet)' => 'ROLE_ADMIN',
                    'Gestionnaire (gestion stock & produits)' => 'ROLE_MANAGER',
                    'Support (gestion tickets)' => 'ROLE_SUPPORT',
                    'Utilisateur (accès standard)' => 'ROLE_USER',
                ],
                'multiple' => true,
                'expanded' => true, // Affiche checkboxes au lieu de select
                'attr' => [
                    'class' => 'form-check',
                ],
                'label_attr' => [
                    'class' => 'form-check-label',
                ],
                'help' => 'Sélectionnez au moins un rôle. ROLE_USER est automatiquement inclus.',
            ]);
    }

    /**
     * Configure les options du formulaire.
     *
     * @param OptionsResolver $resolver Résolveur d'options
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'is_new' => false,
            'csrf_protection' => true,
            'csrf_field_name' => '_token',
            'csrf_token_id' => 'user_form',
        ]);
    }
}
