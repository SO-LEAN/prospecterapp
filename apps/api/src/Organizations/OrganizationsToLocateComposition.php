<?php

declare(strict_types=1);

namespace App\Organizations;

use App\Organizations\Resource\OrganizationsToLocateResource;
use App\Prospecting\Presenter\OrganizationsToLocatePresenter;
use App\Security\IntentLinks;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use Prospecter\Core\Prospecting\Application\Organization\ListOrganizationsToLocate\ListOrganizationsToLocate;
use Prospecter\Core\Reporting\Application\ConsultFigures\ConsultFigures;
use Prospecter\Core\Reporting\Application\ConsultFigures\KeptFigures;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes a slice of the organizations the map cannot place (ADR 0217, 0241): Reporting counts them, as the
 * dashboard does, and Prospecting lists them. Each context answers its own query, side by side. The endpoint and the
 * MCP tool answer with it.
 */
final readonly class OrganizationsToLocateComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $consultFigures,
        #[Target]
        private QueryHandler $listOrganizationsToLocate,
        private ImageResourceFactory $imageResourceFactory,
        private Links $links,
        private IntentLinks $intentLinks,
        private ClockInterface $clock,
    ) {
    }

    public function read(string $memberId, ?string $after): OrganizationsToLocateResource
    {
        $figures = new KeptFigures();
        $this->consultFigures->__invoke(new ConsultFigures($memberId, $this->clock->now()), $figures);
        $presenter = new OrganizationsToLocatePresenter($this->imageResourceFactory, $this->links, $this->intentLinks);
        $this->listOrganizationsToLocate->__invoke(new ListOrganizationsToLocate($memberId, $after), $presenter);

        return new OrganizationsToLocateResource($figures->figures->unlocatedOrganizations, $presenter->items, $presenter->links);
    }
}
