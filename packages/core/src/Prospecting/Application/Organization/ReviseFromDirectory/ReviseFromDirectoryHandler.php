<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ReviseFromDirectory;

use Prospecter\Core\Prospecting\Domain\Model\DirectoryExcerpt;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\Prospecting\Domain\Service\DuplicateSuspicion;
use Prospecter\Core\Prospecting\Domain\Service\SiretUniqueness;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Application\Service\GeoLocalizer;
use Prospecter\Core\SharedKernel\Domain\Company\Siret;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Location\Location;

/**
 * Nothing chosen changes nothing, and saves nothing: a save would give the organization a new revision.
 */
final readonly class ReviseFromDirectoryHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private OrganizationRepository $organizations,
        private Events $events,
        private SiretUniqueness $sirets,
        private GeoLocalizer $geoLocalizer,
        private DuplicateSuspicion $duplicateSuspicion,
    ) {
    }

    public function __invoke(ReviseFromDirectory $command): void
    {
        $excerpt = self::excerptOf($command);

        if ($excerpt->choosesNothing()) {
            return;
        }

        $author = new MemberId($command->prospectorId);
        $organization = $this->organizations->get(new OrganizationId($command->id));
        $organization->reviseFromDirectory($excerpt, $this->locationOf($excerpt->address), by: $author, at: $command->executedAt);
        $this->sirets->ensureAvailableFor($organization);
        $organization->reconsiderDuplicates($this->duplicateSuspicion->resemblingTo($organization), by: $author, at: $command->executedAt);
        $this->organizations->save($organization);
        $this->publishWhatHappenedTo($organization);
    }

    private static function excerptOf(ReviseFromDirectory $command): DirectoryExcerpt
    {
        $address = new Address($command->street, $command->postalCode, $command->city, $command->country);

        return new DirectoryExcerpt($command->corporateName, $command->form, Siret::orNone($command->siret), $address->isEmpty() ? null : $address);
    }

    private function locationOf(?Address $address): ?Location
    {
        return null === $address ? null : $this->geoLocalizer->locate($address);
    }
}
