<?php

namespace App\Form;

use App\Dto\OffreSearch;
use App\Entity\Categorie;
use App\Enum\TypeContrat;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Formulaire GET : URL partageable et compatible avec le bouton « Précédent ». */
class OffreSearchType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('q', SearchType::class, [
                'label' => 'Métier, mot-clé ou entreprise',
                'required' => false,
                'attr' => ['placeholder' => 'Ex. développeur Symfony'],
            ])
            ->add('ville', TextType::class, [
                'label' => 'Ville',
                'required' => false,
                'attr' => ['placeholder' => 'Ex. Sousse', 'autocomplete' => 'address-level2'],
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'label' => 'Catégorie',
                'required' => false,
                'placeholder' => 'Toutes',
                'choice_label' => 'nom',
            ])
            ->add('typeContrat', EnumType::class, [
                'class' => TypeContrat::class,
                'label' => 'Contrat',
                'required' => false,
                'placeholder' => 'Tous',
                'choice_label' => fn (TypeContrat $t) => $t->label(),
            ])
            ->add('salaireMin', IntegerType::class, [
                'label' => 'Salaire minimum (TND/mois)',
                'required' => false,
                'attr' => ['min' => 0, 'step' => 100],
            ])
            ->add('experienceMax', ChoiceType::class, [
                'label' => 'Expérience',
                'required' => false,
                'placeholder' => 'Indifférent',
                'choices' => ['Débutant accepté' => 0, '2 ans max.' => 2, '5 ans max.' => 5],
            ])
            ->add('teletravail', CheckboxType::class, ['label' => 'Télétravail possible', 'required' => false])
            ->add('tri', ChoiceType::class, ['label' => 'Trier par', 'choices' => OffreSearch::TRIS]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => OffreSearch::class,
            'method' => 'GET',
            'csrf_protection' => false,
            'allow_extra_fields' => true, // ?page=2 n'invalide pas le formulaire
        ]);
    }

    /** Paramètres d'URL courts : ?q=...&ville=... */
    public function getBlockPrefix(): string
    {
        return '';
    }
}
