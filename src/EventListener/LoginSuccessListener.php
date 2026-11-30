<?php

namespace App\EventListener;

use App\Entity\Connexion;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

// Keeps a trace of every successful login (failed logins are not recorded)
#[AsEventListener(event: LoginSuccessEvent::class)]
class LoginSuccessListener
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function __invoke(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();

        if (!$user instanceof User) {
            return;
        }

        $connexion = new Connexion(new \DateTime(), $event->getRequest()->getClientIp());
        $connexion->setUser($user);

        $this->entityManager->persist($connexion);
        $this->entityManager->flush();
    }
}
