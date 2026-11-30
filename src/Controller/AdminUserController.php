<?php

namespace App\Controller;

use App\Entity\HistoriqueMotDePasse;
use App\Entity\User;
use App\Form\AdminUserFormType;
use App\Repository\ConnexionRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Also protected by access_control in security.yaml (defense in depth)
#[Route('/admin/utilisateurs')]
#[IsGranted('ROLE_ADMIN')]
class AdminUserController extends AbstractController
{
    #[Route('', name: 'app_admin_user_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('admin/user/index.html.twig', [
            'users' => $userRepository->findAllByInscription(),
        ]);
    }

    #[Route('/nouveau', name: 'app_admin_user_new', methods: ['GET', 'POST'])]
    public function new(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $entityManager): Response
    {
        $user = new User();
        $form = $this->createForm(AdminUserFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();
            /** @var string $role */
            $role = $form->get('role')->getData();

            $hash = $passwordHasher->hashPassword($user, $plainPassword);
            $user->setPassword($hash);
            $user->setRoles($this->rolesFromChoice($role));

            // keep the first password in the history
            $historique = new HistoriqueMotDePasse();
            $historique->setHash($hash);
            $historique->setUser($user);

            $entityManager->persist($user);
            $entityManager->persist($historique);
            $entityManager->flush();

            $this->addFlash('notice', 'Le compte a été créé.');

            return $this->redirectToRoute('app_admin_user_index');
        }

        return $this->render('admin/user/new.html.twig', [
            'userForm' => $form,
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_admin_user_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AdminUserFormType::class, $user, [
            'with_password' => false,
            'current_role' => $this->mainRole($user),
            'role_disabled' => $this->isCurrentUser($user),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // a disabled field keeps its current value, so the role of the admin himself never changes
            /** @var string $role */
            $role = $form->get('role')->getData();
            $user->setRoles($this->rolesFromChoice($role));

            $entityManager->flush();

            $this->addFlash('notice', 'Le compte a été modifié.');

            return $this->redirectToRoute('app_admin_user_index');
        }

        return $this->render('admin/user/edit.html.twig', [
            'user' => $user,
            'userForm' => $form,
        ]);
    }

    #[Route('/{id}/suspendre', name: 'app_admin_user_suspend', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function suspend(User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('suspend'.$user->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide, action annulée.');

            return $this->redirectToRoute('app_admin_user_index');
        }

        if ($this->isCurrentUser($user)) {
            $this->addFlash('danger', 'Vous ne pouvez pas suspendre votre propre compte.');

            return $this->redirectToRoute('app_admin_user_index');
        }

        $user->setEstSuspendu(!$user->isEstSuspendu());
        $entityManager->flush();

        $this->addFlash('notice', $user->isEstSuspendu() ? 'Le compte a été suspendu.' : 'Le compte a été réactivé.');

        return $this->redirectToRoute('app_admin_user_index');
    }

    #[Route('/{id}/supprimer', name: 'app_admin_user_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$user->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide, action annulée.');

            return $this->redirectToRoute('app_admin_user_index');
        }

        if ($this->isCurrentUser($user)) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');

            return $this->redirectToRoute('app_admin_user_index');
        }

        // the password history and the login history are deleted by the database (ON DELETE CASCADE)
        $entityManager->remove($user);
        $entityManager->flush();

        $this->addFlash('notice', 'Le compte a été supprimé.');

        return $this->redirectToRoute('app_admin_user_index');
    }

    #[Route('/{id}/connexions', name: 'app_admin_user_connexions', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function connexions(User $user, ConnexionRepository $connexionRepository): Response
    {
        return $this->render('admin/user/connexions.html.twig', [
            'user' => $user,
            'connexions' => $connexionRepository->findByUserNewestFirst($user),
        ]);
    }

    private function isCurrentUser(User $user): bool
    {
        $currentUser = $this->getUser();

        return $currentUser instanceof User && $currentUser->getId() === $user->getId();
    }

    private function mainRole(User $user): string
    {
        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return 'ROLE_ADMIN';
        }

        if (in_array('ROLE_MOD', $user->getRoles(), true)) {
            return 'ROLE_MOD';
        }

        return 'ROLE_USER';
    }

    /**
     * @return list<string>
     */
    private function rolesFromChoice(string $role): array
    {
        // ROLE_USER is always added by User::getRoles()
        return 'ROLE_USER' === $role ? [] : [$role];
    }
}
