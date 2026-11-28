<?php

namespace App\Command;

use App\Entity\HistoriqueMotDePasse;
use App\Entity\User;
use App\Form\PasswordRules;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Crée un compte administrateur',
)]
class CreateAdminCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $user = new User();
        $user->setEmail((string) $io->ask('Email'));
        $user->setNom((string) $io->ask('Nom'));
        $user->setPrenom((string) $io->ask('Prénom'));
        $user->setAdresse((string) $io->ask('Adresse'));
        $user->setVille((string) $io->ask('Ville'));
        $user->setCodePostal((string) $io->ask('Code postal'));

        // the password is never shown on the screen
        $plainPassword = (string) $io->askHidden('Mot de passe');
        $confirmation = (string) $io->askHidden('Confirmer le mot de passe');

        $errors = [];
        $this->collectErrors($errors, $this->validator->validate($user));
        $this->collectErrors($errors, $this->validator->validate($plainPassword, PasswordRules::constraints()));
        if ($plainPassword !== $confirmation) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }

        if ([] !== $errors) {
            $io->error($errors);

            return Command::FAILURE;
        }

        $hash = $this->passwordHasher->hashPassword($user, $plainPassword);
        $user->setPassword($hash);
        $user->setRoles(['ROLE_ADMIN']);

        // keep the first password in the history
        $historique = new HistoriqueMotDePasse();
        $historique->setHash($hash);
        $historique->setUser($user);

        $this->entityManager->persist($user);
        $this->entityManager->persist($historique);
        $this->entityManager->flush();

        $io->success('Le compte administrateur a été créé.');

        return Command::SUCCESS;
    }

    /**
     * @param string[] $errors
     */
    private function collectErrors(array &$errors, ConstraintViolationListInterface $violations): void
    {
        foreach ($violations as $violation) {
            $errors[] = (string) $violation->getMessage();
        }
    }
}
