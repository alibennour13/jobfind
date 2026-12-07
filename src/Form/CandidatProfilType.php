<?php

namespace App\Form;

use App\Entity\Candidat;
use App\Entity\Competence;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\BirthdayType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class CandidatProfilType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, ['label' => 'Prénom'])
            ->add('nom', TextType::class, ['label' => 'Nom'])
            ->add('telephone', TelType::class, ['label' => 'Téléphone', 'required' => false, 'attr' => ['autocomplete' => 'tel']])
            ->add('dateNaissance', BirthdayType::class, [
                'label' => 'Date de naissance',
                'required' => false,
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('titreProfil', TextType::class, [
                'label' => 'Titre du profil',
                'required' => false,
                'attr' => ['placeholder' => 'Ex. Ingénieur mécatronique, spécialité systèmes embarqués'],
            ])
            ->add('ville', TextType::class, ['label' => 'Ville', 'required' => false])
            ->add('adresse', TextType::class, ['label' => 'Adresse', 'required' => false, 'attr' => ['autocomplete' => 'street-address']])
            ->add('anneesExperience', IntegerType::class, ['label' => 'Années d\'expérience', 'attr' => ['min' => 0, 'max' => 50]])
            ->add('competences', EntityType::class, [
                'class' => Competence::class,
                'choice_label' => 'nom',
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'by_reference' => false,
                'label' => 'Compétences',
            ])
            ->add('resume', TextareaType::class, [
                'label' => 'Présentation',
                'required' => false,
                'attr' => ['rows' => 6],
                'help' => 'Quelques lignes visibles par les recruteurs.',
            ])
            ->add('cv', FileType::class, [
                'label' => 'CV (PDF)',
                'mapped' => false,
                'required' => false,
                'help' => 'PDF, 2 Mo maximum. Il sera proposé par défaut lors de vos candidatures.',
                'attr' => ['accept' => 'application/pdf'],
                'constraints' => [new File(maxSize: '2M', mimeTypes: ['application/pdf'], mimeTypesMessage: 'Le CV doit être un fichier PDF.')],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Candidat::class]);
    }
}
