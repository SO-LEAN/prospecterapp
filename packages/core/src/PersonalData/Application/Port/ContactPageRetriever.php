<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Port;

use Prospecter\Core\PersonalData\Application\Contact\ContactPage;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\Reader;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;

interface ContactPageRetriever
{
    /** Newest first, after the cursor (ADR 0071). */
    public function sliceFor(Reader $reader, ?SearchKey $search, ?string $after, int $max): ContactPage;

    /**
     * In no particular order.
     *
     * @return list<PersonId>
     */
    public function idsFoundByName(Reader $reader, SearchKey $search): array;
}
