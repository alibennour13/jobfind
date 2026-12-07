<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Stockage des fichiers envoyés.
 *  - privés (CV) : var/uploads/<dossier>, servis uniquement après contrôle d'accès ;
 *  - publics (logos) : public/uploads/<dossier>.
 */
final class FileUploader
{
    public const CV = 'cv';
    public const LOGO = 'logos';

    public function __construct(
        private readonly SluggerInterface $slugger,
        #[Autowire('%app.private_upload_dir%')] private readonly string $privateDir,
        #[Autowire('%app.public_upload_dir%')] private readonly string $publicDir,
    ) {
    }

    public function upload(UploadedFile $file, string $dossier): string
    {
        $base = $this->slugger->slug(pathinfo($file->getClientOriginalName(), \PATHINFO_FILENAME))->lower()->truncate(60);
        $nom = \sprintf('%s-%s.%s', $base, bin2hex(random_bytes(6)), $file->guessExtension() ?? 'bin');

        try {
            $file->move($this->getDossier($dossier), $nom);
        } catch (FileException $e) {
            throw new \RuntimeException('Le fichier n\'a pas pu être enregistré.', previous: $e);
        }

        return $nom;
    }

    public function getChemin(string $dossier, string $nom): string
    {
        return $this->getDossier($dossier).'/'.basename($nom);
    }

    public function supprimer(string $dossier, ?string $nom): void
    {
        if (null !== $nom && is_file($chemin = $this->getChemin($dossier, $nom))) {
            unlink($chemin);
        }
    }

    private function getDossier(string $dossier): string
    {
        return match ($dossier) {
            self::CV => $this->privateDir.'/'.self::CV,
            self::LOGO => $this->publicDir.'/'.self::LOGO,
            default => throw new \InvalidArgumentException(\sprintf('Dossier d\'upload inconnu « %s ».', $dossier)),
        };
    }
}
