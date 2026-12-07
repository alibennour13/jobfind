<?php

namespace App\Controller;

use App\Dto\RegistrationData;
use App\Entity\Candidat;
use App\Entity\Recruteur;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use App\Security\EmailVerifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

/** UC-03 : créer un compte (candidat ou recruteur) + vérification de l'e-mail. */
final class RegistrationController extends AbstractController
{
    public function __construct(
        private readonly EmailVerifier $emailVerifier,
        #[Autowire('%app.mailer_from%')] private readonly string $expediteur,
    ) {
    }

    #[Route('/inscription', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em,
        UserRepository $users,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        $data = new RegistrationData();
        if (\in_array($request->query->get('profil'), RegistrationData::PROFILS, true)) {
            $data->profil = $request->query->get('profil');
        }
        $form = $this->createForm(RegistrationFormType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = mb_strtolower(trim((string) $data->email));

            if (null !== $users->findOneBy(['email' => $email])) {
                $form->get('email')->addError(new FormError('Un compte existe déjà avec cette adresse e-mail.'));
            } else {
                $user = 'recruteur' === $data->profil ? new Recruteur() : new Candidat();
                $user->setEmail($email)
                    ->setPrenom((string) $data->prenom)
                    ->setNom((string) $data->nom);
                $user->setPassword($hasher->hashPassword($user, (string) $data->plainPassword));

                $em->persist($user);
                $em->flush();

                $this->emailVerifier->sendEmailConfirmation('app_verify_email', $user,
                    (new TemplatedEmail())
                        ->from(new Address($this->expediteur, 'JobFind'))
                        ->to(new Address($email, $user->getNomComplet()))
                        ->subject('Confirmez votre adresse e-mail – JobFind')
                        ->htmlTemplate('emails/confirmation_email.html.twig')
                        ->context(['user' => $user])
                );

                return $this->redirectToRoute('app_register_check_email', ['email' => $email]);
            }
        }

        return $this->render('registration/register.html.twig', ['form' => $form]);
    }

    #[Route('/inscription/confirmation', name: 'app_register_check_email', methods: ['GET'])]
    public function checkEmail(Request $request): Response
    {
        return $this->render('registration/check_email.html.twig', [
            'email' => $request->query->get('email'),
        ]);
    }

    #[Route('/verifier-email', name: 'app_verify_email', methods: ['GET'])]
    public function verifyUserEmail(Request $request, UserRepository $users): Response
    {
        $user = $users->find($request->query->getInt('id'));
        if (null === $user) {
            return $this->redirectToRoute('app_register');
        }

        try {
            $this->emailVerifier->handleEmailConfirmation($request, $user);
        } catch (VerifyEmailExceptionInterface $e) {
            $this->addFlash('danger', 'Ce lien de confirmation est invalide ou a expiré. Inscrivez-vous de nouveau ou contactez le support.');

            return $this->redirectToRoute('app_register');
        }

        $this->addFlash('success', 'Adresse e-mail confirmée. Vous pouvez maintenant vous connecter.');

        return $this->redirectToRoute('app_login');
    }
}
