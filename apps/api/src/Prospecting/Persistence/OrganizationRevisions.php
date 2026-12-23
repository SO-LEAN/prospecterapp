<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\RevisionRead;
use App\Shared\Persistence\Table;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class OrganizationRevisions
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function watch(string $id): void
    {
        $this->prospectingTable->watchRevision(OrganizationKeys::organization($id), OrganizationKeys::ORGANIZATION);
    }

    public function readAt(string $id, ?int $revision): ?RevisionRead
    {
        return null === $revision ? null : $this->prospectingTable->readAt(OrganizationKeys::organization($id), OrganizationKeys::ORGANIZATION, $revision);
    }

    public function lastRead(string $id): int
    {
        return $this->prospectingTable->revisionRead(OrganizationKeys::organization($id), OrganizationKeys::ORGANIZATION);
    }
}
