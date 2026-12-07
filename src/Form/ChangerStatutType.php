<?php

namespace App\Form;

use App\Enum\StatutCandidature;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;

class ChangerStatutType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('statut', EnumType::class, [
            'class' => StatutCandidature::class,
            'label' => 'Nouveau statut',
            // « Entretien » passe par le formulaire dédié (date et lieu obligatoires).
            'choices' => [StatutCandidature::EN_COURS, StatutCandidature::ACCEPTEE, StatutCandidature::REFUSEE],
            'choice_label' => fn (StatutCandidature $s) => $s->label(),
            'constraints' => [new NotNull()],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => null]);
    }
}
