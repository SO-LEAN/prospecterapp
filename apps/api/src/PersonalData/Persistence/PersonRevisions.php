<?php

declare(strict_types=1);

namespace App\PersonalData\Persistence;

use App\Shared\Persistence\RevisionRead;
use App\Shared\Persistence\Table;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class PersonRevisions
{
    public function __construct(#[Target] private Table $personalDataTable)
    {
    }

    public function watch(string $id): void
    {
        $this->personalDataTable->watchRevision(PersonalDataKeys::person($id), PersonalDataKeys::PERSON);
    }

    public function readAt(string $id, ?int $revision): ?RevisionRead
    {
        return null === $revision ? null : $this->personalDataTable->readAt(PersonalDataKeys::person($id), PersonalDataKeys::PERSON, $revision);
    }

    public function lastRead(string $id): int
    {
        return $this->personalDataTable->revisionRead(PersonalDataKeys::person($id), PersonalDataKeys::PERSON);
    }
}
