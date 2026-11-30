<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
    }

    // Checked after the password, so the message never reveals that an email exists
    public function checkPostAuth(UserInterface $user): void
    {
        if ($user instanceof User && $user->isEstSuspendu()) {
            throw new CustomUserMessageAccountStatusException('Compte suspendu');
        }
    }
}
