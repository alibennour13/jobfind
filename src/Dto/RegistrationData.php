<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/** Données du formulaire d'inscription, avant création du Candidat ou du Recruteur. */
final class RegistrationData
{
    public const PROFILS = ['Je cherche un emploi' => 'candidat', 'Je recrute' => 'recruteur'];

    #[Assert\NotBlank]
    #[Assert\Choice(choices: self::PROFILS)]
    public string $profil = 'candidat';

    #[Assert\NotBlank]
    #[Assert\Length(max: 80)]
    public ?string $prenom = null;

    #[Assert\NotBlank]
    #[Assert\Length(max: 80)]
    public ?string $nom = null;

    #[Assert\NotBlank]
    #[Assert\Email]
    public ?string $email = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 8, max: 4096, minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.')]
    #[Assert\Regex('/\d/', message: 'Le mot de passe doit contenir au moins un chiffre.')]
    #[Assert\NotCompromisedPassword(skipOnError: true)]
    public ?string $plainPassword = null;

    #[Assert\IsTrue(message: 'Vous devez accepter les conditions d\'utilisation.')]
    public bool $agreeTerms = false;
}
