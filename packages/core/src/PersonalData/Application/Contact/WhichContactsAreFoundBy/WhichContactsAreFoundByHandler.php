<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\WhichContactsAreFoundBy;

use Prospecter\Core\PersonalData\Application\Port\ContactPageRetriever;
use Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy\WhichContactsAreFoundBy;
use Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy\WhichContactsAreFoundByOutput;
use Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy\WhichContactsAreFoundByService;
use Prospecter\Core\PersonalData\Domain\Exception\UnknownReader;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\Reader;
use Prospecter\Core\PersonalData\Domain\Port\Readers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;

/**
 * A contact is found by the beginning of their first or last name only, for a member who reads the names unmasked
 * (`Reader::readsTheNames()`). The email stays out of the search, as it does for a member without the right
 * (ADR 0129).
 */
final readonly class WhichContactsAreFoundByHandler implements QueryHandler, WhichContactsAreFoundByService
{
    public function __construct(
        private ContactPageRetriever $contactPageRetriever,
        private Readers $readers,
    ) {
    }

    /**
     * An unknown reader finds nobody. The service refuses nothing.
     */
    public function __invoke(WhichContactsAreFoundBy $query, WhichContactsAreFoundByOutput $output): void
    {
        try {
            $reader = $this->readers->readerFrom(new MemberId($query->readerId));
        } catch (UnknownReader) {
            $output->present([]);

            return;
        }

        $output->present(array_map(static fn (PersonId $id): string => $id->value, $this->foundBy($reader, SearchKey::of($query->search))));
    }

    /**
     * @return list<PersonId>
     */
    private function foundBy(Reader $reader, ?SearchKey $search): array
    {
        return null === $search || !$reader->readsTheNames() ? [] : $this->contactPageRetriever->idsFoundByName($reader, $search);
    }
}
