<?php

namespace App\Command;

use App\Repository\AlerteRepository;
use App\Repository\OffreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

/**
 * UC-10 : envoie aux candidats les nouvelles offres qui correspondent à leurs alertes.
 * À planifier (cron) une fois par jour : 0 8 * * * php bin/console app:alertes:envoyer
 */
#[AsCommand(name: 'app:alertes:envoyer', description: 'Envoie les alertes emploi par e-mail')]
final class EnvoyerAlertesCommand extends Command
{
    public function __construct(
        private readonly AlerteRepository $alertes,
        private readonly OffreRepository $offres,
        private readonly MailerInterface $mailer,
        private readonly EntityManagerInterface $em,
        #[Autowire('%app.mailer_from%')] private readonly string $expediteur,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Affiche les envois sans rien envoyer');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        $maintenant = new \DateTimeImmutable();
        $envois = 0;

        foreach ($this->alertes->findActives() as $alerte) {
            if (!$alerte->estDue($maintenant)) {
                continue;
            }
            $depuis = $alerte->getDernierEnvoi() ?? $alerte->getCreatedAt();
            $offres = array_values(array_filter(
                $this->offres->findPublieesDepuis($depuis),
                fn ($offre) => $alerte->correspond($offre),
            ));

            if ([] !== $offres) {
                $candidat = $alerte->getCandidat();
                $io->writeln(\sprintf('%s : %d offre(s) pour « %s »', $candidat?->getEmail(), \count($offres), $alerte->getResume()));
                if (!$dryRun) {
                    $this->mailer->send((new TemplatedEmail())
                        ->from(new Address($this->expediteur, 'JobFind'))
                        ->to(new Address((string) $candidat?->getEmail(), (string) $candidat?->getNomComplet()))
                        ->subject(\sprintf('%d nouvelle(s) offre(s) pour votre alerte – JobFind', \count($offres)))
                        ->htmlTemplate('emails/alerte.html.twig')
                        ->context(['alerte' => $alerte, 'offres' => \array_slice($offres, 0, 10), 'total' => \count($offres)]));
                }
                ++$envois;
            }
            if (!$dryRun) {
                $alerte->setDernierEnvoi($maintenant);
            }
        }

        if (!$dryRun) {
            $this->em->flush();
        }
        $io->success(\sprintf('%d alerte(s) envoyée(s)%s.', $envois, $dryRun ? ' (simulation)' : ''));

        return Command::SUCCESS;
    }
}
