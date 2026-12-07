<?php

namespace App\Form;

use App\Entity\Candidature;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotNull;

class CandidatureType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $cvConstraints = [new File(maxSize: '2M', mimeTypes: ['application/pdf'], mimeTypesMessage: 'Le CV doit être un fichier PDF.')];
        if (!$options['cv_existant']) {
            $cvConstraints[] = new NotNull(message: 'Ajoutez votre CV au format PDF.');
        }

        $builder
            ->add('cv', FileType::class, [
                'mapped' => false,
                'required' => !$options['cv_existant'],
                'label' => $options['cv_existant'] ? 'Remplacer le CV de votre profil (facultatif)' : 'Votre CV',
                'help' => 'PDF, 2 Mo maximum.',
                'attr' => ['accept' => 'application/pdf'],
                'constraints' => $cvConstraints,
            ])
            ->add('lettreMotivation', TextareaType::class, [
                'label' => 'Lettre de motivation',
                'help' => 'Expliquez en quelques paragraphes pourquoi ce poste vous intéresse (100 caractères minimum).',
                'attr' => ['rows' => 9],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Candidature::class,
            'cv_existant' => false,
        ]);
        $resolver->setAllowedTypes('cv_existant', 'bool');
    }
}
