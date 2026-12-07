<?php

namespace App\Form;

use App\Entity\Alerte;
use App\Entity\Categorie;
use App\Enum\TypeContrat;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AlerteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('motsCles', TextType::class, ['label' => 'Mots-clés', 'required' => false])
            ->add('ville', TextType::class, ['label' => 'Ville', 'required' => false])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'required' => false,
                'placeholder' => 'Toutes',
                'label' => 'Catégorie',
            ])
            ->add('typeContrat', EnumType::class, [
                'class' => TypeContrat::class,
                'required' => false,
                'placeholder' => 'Tous',
                'choice_label' => fn (TypeContrat $t) => $t->label(),
                'label' => 'Contrat',
            ])
            ->add('frequence', ChoiceType::class, ['label' => 'Fréquence', 'choices' => Alerte::FREQUENCES]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Alerte::class]);
    }
}
