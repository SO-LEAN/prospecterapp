<?php

declare(strict_types=1);

namespace App\Prospecting;

use App\Prospecting\Persistence\OrganizationRevisions;
use App\Prospecting\Presenter\OrganizationResourcePresenter;
use App\Prospecting\Resource\OrganizationResource;
use App\Security\IntentLinks;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use Prospecter\Core\Prospecting\Application\Organization\ViewOrganization\ViewOrganization;
use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads an organization as the API shows it. The core's query reads it, and a presenter built for the call presents
 * it (ADR 0085). A command returns nothing, so a controller calls this reader after the command to answer with the
 * fresh resource. A controller also calls it to present an organization that a resolver already read.
 */
final readonly class OrganizationReader
{
    public function __construct(
        #[Target]
        private QueryHandler $viewOrganization,
        private ImageResourceFactory $images,
        private Links $links,
        private IntentLinks $intents,
        private OrganizationRevisions $revisions,
        private ClockInterface $clock,
    ) {
    }

    public function read(string $id): OrganizationResource
    {
        $query = new ViewOrganization($id, $this->clock->now());
        $presenter = $this->presenter($query->asOf);
        $this->revisions->watch($id);
        $this->viewOrganization->__invoke($query, $presenter);

        return $presenter->resource;
    }

    public function resourceOf(OrganizationSheet $organization): OrganizationResource
    {
        $presenter = $this->presenter($this->clock->now());
        $presenter->present($organization);

        return $presenter->resource;
    }

    private function presenter(\DateTimeImmutable $at): OrganizationResourcePresenter
    {
        return new OrganizationResourcePresenter($this->images, $this->links, $this->intents, $this->revisions, $at);
    }
}
