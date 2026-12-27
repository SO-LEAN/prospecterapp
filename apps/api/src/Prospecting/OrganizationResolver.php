<?php

declare(strict_types=1);

namespace App\Prospecting;

use App\Prospecting\Persistence\OrganizationRevisions;
use Prospecter\Core\Prospecting\Application\Organization\ViewOrganization\KeptOrganization;
use Prospecter\Core\Prospecting\Application\Organization\ViewOrganization\ViewOrganization;
use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

final readonly class OrganizationResolver implements ValueResolverInterface
{
    public function __construct(#[Target] private QueryHandler $viewOrganization, private OrganizationRevisions $revisions, private ClockInterface $clock)
    {
    }

    /**
     * @return list<OrganizationSheet>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        if (OrganizationSheet::class !== $argument->getType()) {
            return [];
        }

        return [$this->read($request->attributes->getString('id'))];
    }

    public function read(string $id): OrganizationSheet
    {
        $kept = new KeptOrganization();
        $this->revisions->watch($id);
        $this->viewOrganization->__invoke(new ViewOrganization($id, $this->clock->now()), $kept);

        return $kept->organization;
    }
}
