<?php

declare(strict_types=1);

namespace App\SignIn\Command;

use App\SignIn\Credentials;
use App\SignIn\SuperAdministrators;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:super-administrator:appoint', description: 'Appoint a member super administrator, who validates the sign-ups')]
final readonly class AppointSuperAdministratorCommand
{
    public function __construct(private Credentials $credentials, private SuperAdministrators $superAdministrators)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'The member\'s login email')]
        string $email,
    ): int {
        $memberId = $this->credentials->memberSigningInWith($email);

        if (null === $memberId) {
            $io->error(sprintf('Nobody signs in with "%s".', $email));

            return Command::FAILURE;
        }

        $this->superAdministrators->appoint($memberId);
        $io->success(sprintf('"%s" is a super administrator.', $email));

        return Command::SUCCESS;
    }
}
