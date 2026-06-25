<?php

namespace App\Form;

use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketPriority;
use App\Enum\TicketStatus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TicketType extends AbstractType
{
    /**
     * Configure le formulaire de ticket utilisé pour la création et la modification.
     *
     * @param FormBuilderInterface $builder Constructeur de formulaire
     * @param array $options Options passées par Symfony
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre',
                'required' => true,
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => true,
            ])
            ->add('priority', ChoiceType::class, [
                'label' => 'Priorité',
                'choices' => [
                    'Faible' => TicketPriority::LOW,
                    'Normale' => TicketPriority::MEDIUM,
                    'Haute' => TicketPriority::HIGH,
                    'Critique' => TicketPriority::CRITICAL,
                ],
                'required' => true,
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Ouvert' => TicketStatus::OPEN,
                    'Assigné' => TicketStatus::ASSIGNED,
                    'En cours' => TicketStatus::IN_PROGRESS,
                    'En attente' => TicketStatus::PENDING,
                    'Résolu' => TicketStatus::RESOLVED,
                    'Clos' => TicketStatus::CLOSED,
                ],
                'required' => true,
            ])
            ->add('assignee', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'email',
                'label' => 'Assigné à',
                'required' => false,
                'placeholder' => 'Aucun',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Ticket::class,
        ]);
    }
}
