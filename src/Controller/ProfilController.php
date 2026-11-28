<?php

namespace App\Controller;

use App\Entity\HistoriqueMotDePasse;
use App\Entity\User;
use App\Form\ChangePasswordFormType;
use App\Security\PasswordHistoryChecker;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class ProfilController extends AbstractController
{
    #[Route('/profil', name: 'app_profil')]
    public function index(): Response
    {
        return $this->render('profil/index.html.twig');
    }

    #[Route('/profil/mot-de-passe', name: 'app_profil_mot_de_passe')]
    public function motDePasse(Request $request, UserPasswordHasherInterface $passwordHasher, PasswordHistoryChecker $historyChecker, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $form = $this->createForm(ChangePasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $newPassword */
            $newPassword = $form->get('newPassword')->getData();

            if ($historyChecker->isAlreadyUsed($user, $newPassword)) {
                $form->get('newPassword')->get('first')->addError(new FormError('Ce mot de passe a déjà été utilisé.'));
            } else {
                $hash = $passwordHasher->hashPassword($user, $newPassword);
                $user->setPassword($hash);

                $historique = new HistoriqueMotDePasse();
                $historique->setHash($hash);
                $historique->setUser($user);

                $entityManager->persist($historique);
                $entityManager->flush();

                $this->addFlash('notice', 'Votre mot de passe a été modifié.');

                return $this->redirectToRoute('app_profil');
            }
        }

        return $this->render('profil/mot_de_passe.html.twig', [
            'passwordForm' => $form,
        ]);
    }
}
