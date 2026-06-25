<?php

namespace App\Form;

use App\Entity\Category;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ColorType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire de création et modification d'une catégorie.
 *
 * Mappe les champs du formulaire sur l'entité Category. Le slug est optionnel
 * et généré automatiquement par le controller si laissé vide. La position
 * contrôle l'ordre d'affichage (0 = premier).
 */
class CategoryType extends AbstractType
{
    /**
     * Définit les champs du formulaire catégorie.
     *
     * Champs inclus : name (requis), slug (optionnel, auto-généré),
     * description (textarea), color (colorpicker), icon (Bootstrap Icons),
     * position (entier, défaut 0), active (case à cocher).
     *
     * @param FormBuilderInterface $builder Constructeur de formulaire Symfony
     * @param array                $options Options du formulaire (data_class, etc.)
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
                'attr' => [
                    'placeholder' => 'Ex: Électronique, Vêtements...',
                    'class' => 'form-control'
                ],
                'required' => true,
            ])
            ->add('slug', TextType::class, [
                'label' => 'Slug (URL)',
                'attr' => [
                    'placeholder' => 'Ex: electronique, vetements...',
                    'class' => 'form-control'
                ],
                'help' => 'Identifiant unique pour l\'URL (sera généré automatiquement si vide)',
                'required' => false,
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => [
                    'rows' => 4,
                    'placeholder' => 'Description de la catégorie...',
                    'class' => 'form-control'
                ],
                'required' => false,
            ])
            ->add('color', ColorType::class, [
                'label' => 'Couleur',
                'attr' => [
                    'class' => 'form-control'
                ],
                'help' => 'Couleur d\'identification de la catégorie',
                'required' => false,
            ])
            ->add('icon', TextType::class, [
                'label' => 'Icône',
                'attr' => [
                    'placeholder' => 'Ex: fa-laptop, fa-tshirt...',
                    'class' => 'form-control'
                ],
                'help' => 'Classe CSS de l\'icône FontAwesome',
                'required' => false,
            ])
            ->add('position', IntegerType::class, [
                'label' => 'Position',
                'attr' => [
                    'min' => 0,
                    'class' => 'form-control'
                ],
                'help' => 'Ordre d\'affichage (0 = premier)',
                'required' => false,
                'data' => 0,
            ])
            ->add('active', CheckboxType::class, [
                'label' => 'Active',
                'required' => false,
                'attr' => [
                    'class' => 'form-check-input'
                ],
            ])
        ;
    }

    /**
     * Configure les options du formulaire.
     *
     * Lie le formulaire à l'entité Category pour le mapping automatique.
     *
     * @param OptionsResolver $resolver Résolveur d'options Symfony Forms
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Category::class,
        ]);
    }
}
