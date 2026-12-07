<?php

namespace App\Form;

use App\Entity\Entreprise;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

class EntrepriseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, ['label' => 'Nom de l\'entreprise', 'attr' => ['autocomplete' => 'organization']])
            ->add('secteur', TextType::class, ['label' => 'Secteur d\'activité', 'attr' => ['placeholder' => 'Ex. Industrie automobile']])
            ->add('taille', ChoiceType::class, [
                'label' => 'Effectif',
                'choices' => array_combine(array_map(fn ($t) => $t.' salariés', Entreprise::TAILLES), Entreprise::TAILLES),
            ])
            ->add('ville', TextType::class, ['label' => 'Ville'])
            ->add('adresse', TextType::class, ['label' => 'Adresse', 'required' => false])
            ->add('siteWeb', UrlType::class, ['label' => 'Site web', 'required' => false, 'default_protocol' => 'https'])
            ->add('description', TextareaType::class, ['label' => 'Présentation', 'required' => false, 'attr' => ['rows' => 6]])
            ->add('logo', FileType::class, [
                'label' => 'Logo',
                'mapped' => false,
                'required' => false,
                'help' => 'PNG, JPG, WebP ou SVG, 1 Mo maximum, format carré conseillé.',
                'attr' => ['accept' => 'image/png,image/jpeg,image/webp,image/svg+xml'],
                'constraints' => [new Image(maxSize: '1M', mimeTypes: ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Entreprise::class]);
    }
}
