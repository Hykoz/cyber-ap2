<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

// Tells if a plain password was already used by the user (current one included)
class PasswordHistoryChecker
{
    public function __construct(private PasswordHasherFactoryInterface $passwordHasherFactory)
    {
    }

    public function isAlreadyUsed(User $user, string $plainPassword): bool
    {
        $hasher = $this->passwordHasherFactory->getPasswordHasher($user);

        // current password
        if ($user->getPassword() !== null && $hasher->verify($user->getPassword(), $plainPassword)) {
            return true;
        }

        // all the previous passwords
        foreach ($user->getHistoriqueMotDePasses() as $historique) {
            if ($hasher->verify($historique->getHash(), $plainPassword)) {
                return true;
            }
        }

        return false;
    }
}
