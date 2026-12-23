<?php

declare(strict_types=1);

namespace App\Keys;

use App\Accounts\Persistence\DynamoAccountRepository;
use App\Accounts\Persistence\DynamoMemberRepository;
use App\Accounts\Persistence\DynamoSignUpRepository;
use App\PersonalData\Persistence\DynamoPersonRepository;
use App\Prospecting\Persistence\DynamoExchangeRepository;
use App\Prospecting\Persistence\DynamoOrganizationRepository;
use App\Prospecting\Persistence\DynamoToDoRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * It can run any number of times.
 */
#[AsCommand(name: 'app:keys:rebuild', description: 'Rewrite the keys that the tables derive from the aggregates: the organizations\' and persons\' search keys, the keys that list the exchanges by account, the accounts and their members, the sign-ups, the exchanges\' and to-dos\' calendar links, the reservations of the contacts\' links and of the organizations\' links and website domains')]
final readonly class RebuildKeysCommand
{
    public function __construct(
        private DynamoOrganizationRepository $organizations,
        private DynamoPersonRepository $persons,
        private DynamoExchangeRepository $exchanges,
        private DynamoAccountRepository $accounts,
        private DynamoMemberRepository $members,
        private DynamoSignUpRepository $signUps,
        private DynamoToDoRepository $toDos,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->success(sprintf(
            'Wrote the keys of %d organizations, %d persons, %d exchanges, %d accounts, %d members, %d sign-ups and %d to-dos.',
            $this->organizations->writeTheKeysAgain(),
            $this->persons->writeTheKeysAgain(),
            $this->exchanges->writeTheKeysAgain(),
            $this->accounts->writeTheKeysAgain(),
            $this->members->writeTheKeysAgain(),
            $this->signUps->writeTheKeysAgain(),
            $this->toDos->writeTheKeysAgain(),
        ));

        return Command::SUCCESS;
    }
}
