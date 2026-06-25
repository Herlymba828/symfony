<?php

namespace App\Form;

use App\Entity\Product;
use App\Entity\Category;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Formulaire de création et modification d'un produit.
 *
 * Mappe les champs du formulaire sur l'entité Product avec contraintes de
 * validation intégrées. Le champ imageFile est non-mappé (mapped: false)
 * car la gestion du fichier est traitée manuellement par ImageService dans
 * le controller : le formulaire collecte l'UploadedFile, le service l'enregistre
 * et met à jour imageFilename sur l'entité.
 *
 * Contraintes de validation embarquées :
 *   - name        : requis, max 255 car.
 *   - description : requise
 *   - price       : requis, positif strict, 2 décimales
 *   - quantity    : requis, positif ou nul
 *   - imageFile   : max 5 Mo, formats JPEG/PNG/WebP/GIF uniquement
 */
class ProductType extends AbstractType
{
    /**
     * Définit les champs du formulaire produit.
     *
     * Champs inclus : name, brand (optionnel), model (optionnel), description,
     * price (NumberType avec scale=2), quantity (IntegerType), category
     * (EntityType vers Category), imageFile (FileType non-mappé).
     *
     * @param FormBuilderInterface $builder Constructeur de formulaire Symfony
     * @param array                $options Options du formulaire (data_class, etc.)
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du produit',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le nom est requis']),
                    new Assert\Length([
                        'max' => 255,
                        'maxMessage' => 'Le nom ne peut pas dépasser {{ limit }} caractères'
                    ])
                ],
                'attr' => [
                    'placeholder' => 'Ex: iPhone 15 Pro'
                ]
            ])
            ->add('brand', TextType::class, [
                'label' => 'Marque',
                'required' => false,
                'constraints' => [
                    new Assert\Length([
                        'max' => 255,
                        'maxMessage' => 'La marque ne peut pas dépasser {{ limit }} caractères'
                    ])
                ],
                'attr' => [
                    'placeholder' => 'Ex: Apple'
                ]
            ])
            ->add('model', TextType::class, [
                'label' => 'Modèle',
                'required' => false,
                'constraints' => [
                    new Assert\Length([
                        'max' => 255,
                        'maxMessage' => 'Le modèle ne peut pas dépasser {{ limit }} caractères'
                    ])
                ],
                'attr' => [
                    'placeholder' => 'Ex: A2848'
                ]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'La description est requise']),
                ],
                'attr' => [
                    'rows' => 4,
                    'placeholder' => 'Décrivez les caractéristiques du produit...'
                ]
            ])
            ->add('price', NumberType::class, [
                'label' => 'Prix (€)',
                'scale' => 2,
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le prix est requis']),
                    new Assert\Positive(['message' => 'Le prix doit être positif']),
                ],
                'attr' => [
                    'step' => '0.01',
                    'placeholder' => '0.00'
                ]
            ])
            ->add('quantity', IntegerType::class, [
                'label' => 'Quantité en stock',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'La quantité est requise']),
                    new Assert\PositiveOrZero(['message' => 'La quantité doit être positive ou nulle']),
                ],
                'attr' => [
                    'min' => 0,
                    'placeholder' => '0'
                ]
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'label' => 'Catégorie',
                'placeholder' => 'Sélectionnez une catégorie',
                'required' => false,
                'attr' => [
                    'class' => 'form-select'
                ]
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Image du produit',
                'required' => false,
                'mapped' => false,
                'constraints' => [
                    new Assert\File([
                        'maxSize' => '5M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                            'image/gif',
                        ],
                        'mimeTypesMessage' => 'Veuillez télécharger une image valide (JPEG, PNG, WebP ou GIF)',
                    ])
                ],
            ]);
    }

    /**
     * Configure les options du formulaire.
     *
     * Lie le formulaire à l'entité Product pour le mapping automatique
     * des champs (sauf imageFile qui est mapped: false).
     *
     * @param OptionsResolver $resolver Résolveur d'options Symfony Forms
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}