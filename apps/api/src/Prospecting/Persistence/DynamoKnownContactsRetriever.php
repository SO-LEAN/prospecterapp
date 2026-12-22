<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Port\KnownContactsRetriever;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the links `CONTACT#<person>` / `ORGANIZATION#<id>` that `DynamoOrganizationRepository` writes, then the items
 * that `DynamoContactToAttachRepository` writes, without restoring the organizations or the contacts to attach (ADR
 * 0088).
 */
final readonly class DynamoKnownContactsRetriever implements KnownContactsRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function all(): iterable
    {
        foreach ($this->prospectingTable->scan(OrganizationKeys::contact('')) as $link) {
            yield substr(Typed::string($link['PK']), strlen(OrganizationKeys::contact(''))) => Typed::string($link['accountId']);
        }

        foreach ($this->prospectingTable->scan(DynamoContactToAttachRepository::key('')) as $item) {
            $contactToAttach = Typed::document($item['contactToAttach']);

            yield Typed::string($contactToAttach['id']) => Typed::string($contactToAttach['accountId']);
        }
    }
}
