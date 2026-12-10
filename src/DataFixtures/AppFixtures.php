<?php

namespace App\DataFixtures;

use App\Entity\Administrateur;
use App\Entity\Alerte;
use App\Entity\Candidat;
use App\Entity\Categorie;
use App\Entity\Competence;
use App\Entity\Entreprise;
use App\Entity\Entretien;
use App\Entity\Experience;
use App\Entity\Formation;
use App\Entity\Offre;
use App\Entity\Recruteur;
use App\Entity\User;
use App\Enum\StatutCandidature;
use App\Enum\StatutOffre;
use App\Enum\TypeContrat;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Jeu de démonstration. Tous les comptes ont le mot de passe « Password123 ».
 *  - admin@jobfind.tn
 *  - recruteur@jobfind.tn (Sagemcom Tunisie), rh@vermeg.tn, talents@telnet.tn
 *  - un recruteur par nouvelle entreprise : sofrecom@demo.jobfind.tn, capgemini@demo.jobfind.tn, tekconsult@demo.jobfind.tn…
 *  - candidat@jobfind.tn + 5 autres candidats
 */
final class AppFixtures extends Fixture
{
    private const MOT_DE_PASSE = 'Password123';

    private const CATEGORIES = [
        'Développement web & mobile' => 'bi-code-slash',
        'Systèmes embarqués' => 'bi-cpu',
        'Mécatronique & robotique' => 'bi-robot',
        'Data & intelligence artificielle' => 'bi-graph-up-arrow',
        'Réseaux & télécoms' => 'bi-broadcast',
        'Qualité & méthodes' => 'bi-clipboard-check',
        'Maintenance industrielle' => 'bi-tools',
        'Cybersécurité' => 'bi-shield-lock',
    ];

    private const COMPETENCES = [
        'PHP', 'Symfony', 'JavaScript', 'React', 'Flutter', 'Python', 'C / C++', 'Java',
        'SQL', 'Docker', 'Linux', 'Git', 'STM32', 'ROS', 'SolidWorks', 'Automates Siemens',
        'Machine Learning', 'Lean Six Sigma', 'Réseaux Cisco', 'Anglais professionnel',
    ];

    /**
     * Entreprises et leur recruteur de démonstration.
     * clé => [nom, secteur, taille, ville, site web, [prénom, nom, e-mail du recruteur]]
     * Les e-mails des nouvelles entreprises sont fictifs (domaine demo.jobfind.tn).
     */
    private const ENTREPRISES = [
        'sagemcom' => ['Sagemcom Tunisie', 'Électronique & télécoms', '1000+', 'Ben Arous', 'https://www.sagemcom.com', ['Nadia', 'Hammami', 'recruteur@jobfind.tn']],
        'vermeg' => ['Vermeg', 'Édition de logiciels financiers', '1000+', 'Tunis', 'https://www.vermeg.com', ['Karim', 'Bouzid', 'rh@vermeg.tn']],
        'telnet' => ['Telnet', 'Ingénierie & R&D', '201-1000', 'Tunis', 'https://www.groupe-telnet.com', ['Ines', 'Chaabane', 'talents@telnet.tn']],
        'draexlmaier' => ['Draexlmaier Tunisie', 'Industrie automobile', '1000+', 'Sousse', 'https://www.draexlmaier.com', ['Mehdi', 'Sassi', 'rh@draexlmaier.tn']],
        'innovalab' => ['InnovaLab', 'Startup IoT industriel', '11-50', 'Sousse', null, ['Rania', 'Kefi', 'contact@innovalab.tn']],
        // --- Nouvelles entreprises ---
        'sofrecom' => ['Sofrecom Tunisie', 'Conseil & ingénierie télécoms', '1000+', 'Tunis', 'https://www.sofrecom.com', ['Sami', 'Ayari', 'sofrecom@demo.jobfind.tn']],
        'capgemini' => ['Capgemini Tunisie', 'Conseil & services numériques', '1000+', 'Tunis', 'https://www.capgemini.com', ['Leila', 'Mansouri', 'capgemini@demo.jobfind.tn']],
        'tekconsult' => ['TekConsult', 'Conseil IT & intégration', '51-200', 'Tunis', null, ['Walid', 'Gharsalli', 'tekconsult@demo.jobfind.tn']],
        'talan' => ['Talan Tunisie', 'Conseil en innovation & data', '1000+', 'Tunis', 'https://www.talan.com', ['Asma', 'Belhaj', 'talan@demo.jobfind.tn']],
        'proxym' => ['Proxym Group', 'Édition logicielle & mobile', '201-1000', 'Sousse', 'https://www.proxym-group.com', ['Firas', 'Khemiri', 'proxym@demo.jobfind.tn']],
        'actia' => ['Actia Engineering Services', 'Électronique embarquée automobile', '1000+', 'Tunis', 'https://www.actia.com', ['Hela', 'Dridi', 'actia@demo.jobfind.tn']],
        'leoni' => ['LEONI Tunisie', 'Câblage automobile', '1000+', 'Sousse', 'https://www.leoni.com', ['Anis', 'Mabrouk', 'leoni@demo.jobfind.tn']],
        'wevioo' => ['Wevioo', 'Transformation digitale', '201-1000', 'Tunis', 'https://www.wevioo.com', ['Yasmine', 'Toumi', 'wevioo@demo.jobfind.tn']],
    ];

    /** [entreprise, titre, catégorie, contrat, ville, min, max, exp, télétravail, compétences] */
    private const OFFRES = [
        ['sagemcom', 'Développeur·se Symfony confirmé·e', 'Développement web & mobile', TypeContrat::CDI, 'Tunis', 2800, 3800, 3, true, ['PHP', 'Symfony', 'SQL', 'Docker', 'Git']],
        ['vermeg', 'Ingénieur·e systèmes embarqués STM32', 'Systèmes embarqués', TypeContrat::CDI, 'Ben Arous', 2500, 3500, 2, false, ['C / C++', 'STM32', 'Linux', 'Git']],
        ['telnet', 'Stage PFE – Robot mobile autonome sous ROS', 'Mécatronique & robotique', TypeContrat::STAGE, 'Sousse', 600, 800, 0, false, ['ROS', 'Python', 'C / C++', 'Linux']],
        ['draexlmaier', 'Data Scientist – maintenance prédictive', 'Data & intelligence artificielle', TypeContrat::CDI, 'Sousse', 3000, 4200, 2, true, ['Python', 'Machine Learning', 'SQL']],
        ['innovalab', 'Développeur·se mobile Flutter', 'Développement web & mobile', TypeContrat::CDD, 'Tunis', 2000, 2800, 1, true, ['Flutter', 'Git', 'Anglais professionnel']],
        ['sagemcom', 'Ingénieur·e méthodes Lean', 'Qualité & méthodes', TypeContrat::CDI, 'Sousse', 2400, 3200, 3, false, ['Lean Six Sigma', 'Anglais professionnel']],
        ['vermeg', 'Technicien·ne maintenance automatismes', 'Maintenance industrielle', TypeContrat::CDI, 'Sousse', 1400, 1900, 2, false, ['Automates Siemens']],
        ['telnet', 'Stage PFE – Tableau de bord qualité temps réel', 'Qualité & méthodes', TypeContrat::STAGE, 'Sousse', 500, 700, 0, false, ['Python', 'SQL', 'Lean Six Sigma']],
        ['draexlmaier', 'Ingénieur·e réseaux & sécurité', 'Réseaux & télécoms', TypeContrat::CDI, 'Tunis', 2600, 3600, 3, false, ['Réseaux Cisco', 'Linux']],
        ['innovalab', 'Analyste SOC junior', 'Cybersécurité', TypeContrat::CDI, 'Tunis', 2200, 3000, 1, true, ['Linux', 'Python', 'Réseaux Cisco']],
        ['sagemcom', 'Développeur·se React / Node', 'Développement web & mobile', TypeContrat::FREELANCE, 'Sfax', 3500, 5000, 4, true, ['JavaScript', 'React', 'Docker']],
        ['vermeg', 'Alternance – Ingénieur·e conception mécanique', 'Mécatronique & robotique', TypeContrat::ALTERNANCE, 'Monastir', 900, 1200, 0, false, ['SolidWorks']],
        ['telnet', 'Ingénieur·e IoT industriel', 'Systèmes embarqués', TypeContrat::CDI, 'Sousse', 2600, 3400, 2, true, ['C / C++', 'Python', 'Docker', 'Linux']],
        ['draexlmaier', 'Développeur·se Java Spring', 'Développement web & mobile', TypeContrat::CDI, 'Tunis', 3000, 4000, 3, false, ['Java', 'SQL', 'Docker', 'Git']],
        ['innovalab', 'Ingénieur·e MLOps', 'Data & intelligence artificielle', TypeContrat::CDI, 'Tunis', null, null, 3, true, ['Python', 'Docker', 'Machine Learning', 'Linux']],
        ['sagemcom', 'Intérim – Opérateur·rice régleur·se CNC', 'Maintenance industrielle', TypeContrat::INTERIM, 'Monastir', 1100, 1300, 1, false, []],
        // --- Offres des nouvelles entreprises ---
        ['sofrecom', 'Ingénieur·e cloud & DevOps télécoms', 'Réseaux & télécoms', TypeContrat::CDI, 'Tunis', 2800, 3800, 2, true, ['Docker', 'Linux', 'Python', 'Réseaux Cisco']],
        ['capgemini', 'Consultant·e développeur·se Java junior', 'Développement web & mobile', TypeContrat::CDI, 'Tunis', 2200, 3000, 0, true, ['Java', 'SQL', 'Git', 'Anglais professionnel']],
        ['tekconsult', 'Développeur·se full-stack Symfony / React', 'Développement web & mobile', TypeContrat::CDI, 'Tunis', 2400, 3400, 2, true, ['PHP', 'Symfony', 'React', 'SQL']],
        ['talan', 'Data Engineer junior', 'Data & intelligence artificielle', TypeContrat::CDI, 'Tunis', 2500, 3300, 1, true, ['Python', 'SQL', 'Docker']],
        ['proxym', 'Stage PFE – Application mobile Flutter', 'Développement web & mobile', TypeContrat::STAGE, 'Sousse', 500, 700, 0, false, ['Flutter', 'Git']],
        ['actia', 'Ingénieur·e logiciel embarqué automobile', 'Systèmes embarqués', TypeContrat::CDI, 'Tunis', 2700, 3600, 2, false, ['C / C++', 'STM32', 'Git']],
        ['leoni', 'Ingénieur·e qualité automobile', 'Qualité & méthodes', TypeContrat::CDI, 'Sousse', 2300, 3100, 2, false, ['Lean Six Sigma', 'Anglais professionnel']],
        ['wevioo', 'Analyste cybersécurité', 'Cybersécurité', TypeContrat::CDI, 'Tunis', 2600, 3500, 2, true, ['Linux', 'Python', 'Réseaux Cisco']],
    ];

    private const CANDIDATS = [
        ['Oussema', 'Zayene', 'candidat@jobfind.tn', 'Élève ingénieur mécatronique – systèmes embarqués', 'Sousse', 0, ['Python', 'C / C++', 'STM32', 'ROS', 'Lean Six Sigma', 'Flutter']],
        ['Amira', 'Ben Salah', 'amira.bensalah@example.tn', 'Développeuse full-stack PHP', 'Tunis', 3, ['PHP', 'Symfony', 'JavaScript', 'SQL', 'Git']],
        ['Youssef', 'Trabelsi', 'youssef.trabelsi@example.tn', 'Data scientist', 'Sfax', 2, ['Python', 'Machine Learning', 'SQL']],
        ['Mariem', 'Gharbi', 'mariem.gharbi@example.tn', 'Ingénieure réseaux', 'Tunis', 4, ['Réseaux Cisco', 'Linux']],
        ['Hamza', 'Jlassi', 'hamza.jlassi@example.tn', 'Technicien maintenance', 'Monastir', 5, ['Automates Siemens']],
        ['Sarra', 'Mejri', 'sarra.mejri@example.tn', 'Développeuse mobile', 'Sousse', 1, ['Flutter', 'JavaScript', 'Git']],
    ];

    private const LETTRE = "Madame, Monsieur,\n\nVotre offre a retenu toute mon attention : elle correspond à la fois à ma formation et aux projets que j'ai menés, en équipe comme en autonomie. Rigoureux et curieux, je souhaite mettre mes compétences au service de votre équipe et continuer à progresser à vos côtés.\n\nJe serais ravi d'échanger avec vous lors d'un entretien.\n\nCordialement.";

    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
        private readonly SluggerInterface $slugger,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        mt_srand(2026);

        $categories = [];
        foreach (self::CATEGORIES as $nom => $icone) {
            $categories[$nom] = (new Categorie())->setNom($nom)->setIcone($icone)->setSlug($this->slug($nom));
            $manager->persist($categories[$nom]);
        }

        $competences = [];
        foreach (self::COMPETENCES as $nom) {
            $competences[$nom] = (new Competence())->setNom($nom);
            $manager->persist($competences[$nom]);
        }

        $admin = (new Administrateur())->setNiveauAcces(2);
        $this->compte($admin, 'admin@jobfind.tn', 'Admin', 'JobFind');
        $manager->persist($admin);

        // Entreprises + un recruteur chacune
        $entreprises = [];
        $recruteurs = [];
        foreach (self::ENTREPRISES as $cle => [$nom, $secteur, $taille, $ville, $site, [$prenomRh, $nomRh, $emailRh]]) {
            $entreprise = (new Entreprise())
                ->setNom($nom)->setSlug($this->slug($nom))->setSecteur($secteur)->setTaille($taille)
                ->setVille($ville)->setSiteWeb($site)->setAdresse($ville.', Tunisie')
                ->setDescription(\sprintf('%s est un acteur reconnu du secteur « %s ». Nous recrutons des profils techniques motivés pour accompagner notre croissance en Tunisie et à l\'international.', $nom, mb_strtolower($secteur)));
            $manager->persist($entreprise);
            $entreprises[$cle] = $entreprise;

            $recruteur = (new Recruteur())->setPoste('Chargé·e de recrutement');
            $this->compte($recruteur, $emailRh, $prenomRh, $nomRh);
            $entreprise->addRecruteur($recruteur);
            $manager->persist($recruteur);
            $recruteurs[$cle] = $recruteur;
        }

        // Offres : chacune rattachée à son entreprise, publiées à des dates étalées
        $offres = [];
        foreach (self::OFFRES as $i => [$cle, $titre, $cat, $contrat, $ville, $min, $max, $exp, $tele, $comps]) {
            $entreprise = $entreprises[$cle];
            $offre = (new Offre())
                ->setTitre($titre)->setSlug($this->slug($titre))
                ->setCategorie($categories[$cat])->setTypeContrat($contrat)->setVille($ville)
                ->setSalaireMin($min)->setSalaireMax($max)->setExperienceRequise($exp)->setTeletravail($tele)
                ->setAuteur($recruteurs[$cle])
                ->setDescription($this->description($titre, $entreprise->getNom()))
                ->setDateExpiration(new \DateTimeImmutable(\sprintf('+%d days', 10 + ($i * 7) % 45)));
            foreach ($comps as $c) {
                $offre->addCompetence($competences[$c]);
            }
            $entreprise->addOffre($offre);
            $offre->publier();
            $offre->setDatePublication(new \DateTimeImmutable(\sprintf('-%d days', $i % 12)));
            $manager->persist($offre);
            $offres[] = $offre;
        }
        // Quelques statuts variés pour le back-office
        $offres[14]->setStatut(StatutOffre::BROUILLON)->setDatePublication(null);
        $offres[15]->archiver();

        // Candidats
        $candidats = [];
        foreach (self::CANDIDATS as [$prenom, $nom, $email, $titre, $ville, $exp, $comps]) {
            $candidat = (new Candidat())
                ->setTitreProfil($titre)->setVille($ville)->setAnneesExperience($exp)
                ->setCvFilename('cv-demo.pdf')
                ->setResume('Profil motivé, à l\'aise en équipe, intéressé par les projets techniques à fort impact.');
            $this->compte($candidat, $email, $prenom, $nom);
            $candidat->setTelephone('+216 '.mt_rand(20, 99).' '.mt_rand(100, 999).' '.mt_rand(100, 999));
            foreach ($comps as $c) {
                $candidat->addCompetence($competences[$c]);
            }
            $candidat->addFormation((new Formation())->setDiplome('Diplôme d\'ingénieur')->setEtablissement('ENISo')->setAnneeObtention(2027 - $exp));
            if ($exp > 0) {
                $candidat->addExperience((new Experience())->setPoste($titre)->setEntrepriseNom('Entreprise précédente')
                    ->setDateDebut(new \DateTimeImmutable(\sprintf('-%d years', $exp))));
            }
            $manager->persist($candidat);
            $candidats[] = $candidat;
        }

        // Candidatures avec des statuts variés
        $statuts = StatutCandidature::cases();
        foreach ($candidats as $ci => $candidat) {
            foreach ([0, 3, 7] as $decalage) {
                $offre = $offres[($ci * 2 + $decalage) % 14];
                if (!$offre->estOuverte() || $candidat->aDejaPostule($offre)) {
                    continue;
                }
                $candidature = $candidat->postuler($offre, self::LETTRE, 'cv-demo.pdf');
                $statut = $statuts[($ci + $decalage) % \count($statuts)];
                if (StatutCandidature::ENTRETIEN === $statut) {
                    $candidature->planifierEntretien((new Entretien())
                        ->setDateHeure(new \DateTimeImmutable('+5 days 10:00'))
                        ->setType('visio')->setLienVisio('https://meet.example.com/jobfind-'.$ci));
                } elseif (StatutCandidature::EN_ATTENTE !== $statut) {
                    $candidature->changerStatut($statut);
                }
                $manager->persist($candidature);
                if ($candidature->getEntretien()) {
                    $manager->persist($candidature->getEntretien());
                }
            }
        }

        // Une alerte et des favoris pour le compte de démonstration
        $demo = $candidats[0];
        $demo->addAlerte((new Alerte())->setMotsCles('stage')->setCategorie($categories['Mécatronique & robotique']));
        foreach ([$offres[3], $offres[12]] as $offre) {
            if ($favori = $demo->ajouterFavori($offre)) {
                $manager->persist($favori);
            }
        }

        $manager->flush();
    }

    private function compte(User $user, string $email, string $prenom, string $nom): void
    {
        $user->setEmail($email)->setPrenom($prenom)->setNom($nom)->setIsVerified(true);
        $user->setPassword($this->hasher->hashPassword($user, self::MOT_DE_PASSE));
    }

    private function slug(string $texte): string
    {
        return $this->slugger->slug($texte)->lower()->toString();
    }

    private function description(string $titre, string $entreprise): string
    {
        return <<<TXT
            {$entreprise} renforce ses équipes et recherche un·e {$titre}.

            Vos missions
            - Participer à la conception et à la réalisation des projets de l'équipe.
            - Rédiger la documentation technique et partager les bonnes pratiques.
            - Travailler en méthode agile avec les équipes produit et qualité.

            Votre profil
            - Formation d'ingénieur ou équivalent.
            - Autonomie, rigueur et goût du travail en équipe.
            - Bon niveau d'anglais technique.

            Ce que nous offrons
            - Parcours d'intégration et formations certifiantes.
            - Assurance groupe et transport.
            TXT;
    }
}