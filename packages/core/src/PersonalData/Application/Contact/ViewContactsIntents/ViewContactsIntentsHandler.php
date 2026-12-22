<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\ViewContactsIntents;

use Prospecter\Core\PersonalData\Domain\Model\ContactsIntent;
use Prospecter\Core\PersonalData\Domain\Port\Readers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewContactsIntentsHandler implements QueryHandler
{
    public function __construct(private Readers $readers)
    {
    }

    public function __invoke(ViewContactsIntents $query, ViewContactsIntentsOutput $output): void
    {
        $reader = $this->readers->readerFrom(new MemberId($query->readerId));

        $output->present(array_map(static fn (ContactsIntent $intent): string => $intent->name, $reader->contactsIntents()));
    }
}
