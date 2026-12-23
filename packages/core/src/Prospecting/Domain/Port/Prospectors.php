<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Port;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownProspector;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface Prospectors
{
    /**
     * @throws UnknownProspector
     */
    public function prospectorFrom(MemberId $id): Prospector;

    /**
     * @param list<MemberId> $ids
     *
     * @return list<Prospector> in the order given, without the unknown ones
     */
    public function prospectorsFrom(array $ids): array;
}
