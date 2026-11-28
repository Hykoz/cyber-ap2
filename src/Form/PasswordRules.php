<?php

namespace App\Form;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotCompromisedPassword;
use Symfony\Component\Validator\Constraints\Regex;

// Password policy shared by registration, password change, admin form...
class PasswordRules
{
    /**
     * @return Constraint[]
     */
    public static function constraints(): array
    {
        return [
            new NotBlank(
                message: 'Le mot de passe est obligatoire.',
            ),
            new Length(
                min: 12,
                minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.',
                // max length allowed by Symfony for security reasons
                max: 4096,
            ),
            new Regex(
                pattern: '/[A-Z]/',
                message: 'Le mot de passe doit contenir au moins une majuscule.',
            ),
            new Regex(
                pattern: '/[a-z]/',
                message: 'Le mot de passe doit contenir au moins une minuscule.',
            ),
            new Regex(
                pattern: '/\d/',
                message: 'Le mot de passe doit contenir au moins un chiffre.',
            ),
            new Regex(
                pattern: '/[^A-Za-z0-9]/',
                message: 'Le mot de passe doit contenir au moins un caractère spécial.',
            ),
            new NotCompromisedPassword(
                message: 'Ce mot de passe apparaît dans une fuite de données connue, choisissez-en un autre.',
                skipOnError: true,
            ),
        ];
    }
}
