<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Competence;
use App\Entity\Offre;
use App\Enum\TypeContrat;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;

class OffreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, ['label' => 'Intitulé du poste', 'attr' => ['placeholder' => 'Ex. Développeur·se Symfony confirmé·e']])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'placeholder' => 'Choisir une catégorie',
                'label' => 'Catégorie',
            ])
            ->add('typeContrat', EnumType::class, [
                'class' => TypeContrat::class,
                'label' => 'Type de contrat',
                'choice_label' => fn (TypeContrat $t) => $t->label(),
                'placeholder' => 'Choisir',
            ])
            ->add('ville', TextType::class, ['label' => 'Ville'])
            ->add('teletravail', CheckboxType::class, ['label' => 'Télétravail possible', 'required' => false])
            ->add('salaireMin', IntegerType::class, ['label' => 'Salaire min. (TND/mois)', 'required' => false, 'attr' => ['min' => 0, 'step' => 100]])
            ->add('salaireMax', IntegerType::class, ['label' => 'Salaire max. (TND/mois)', 'required' => false, 'attr' => ['min' => 0, 'step' => 100]])
            ->add('experienceRequise', IntegerType::class, ['label' => 'Expérience requise (années)', 'attr' => ['min' => 0, 'max' => 30]])
            ->add('dateExpiration', DateType::class, [
                'label' => 'Date limite de candidature',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'constraints' => [new GreaterThanOrEqual('today', message: 'La date limite ne peut pas être passée.')],
            ])
            ->add('competences', EntityType::class, [
                'class' => Competence::class,
                'choice_label' => 'nom',
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'label' => 'Compétences recherchées',
                'by_reference' => false,
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description du poste',
                'help' => 'Missions, profil recherché, avantages. 50 caractères minimum.',
                'attr' => ['rows' => 10],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Offre::class]);
    }
}
