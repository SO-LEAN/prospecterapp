<?php

declare(strict_types=1);

namespace App\Opportunities;

use App\Security\User;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\ViewOpportunity\KeptOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\ViewOpportunity\ViewOpportunity;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

final readonly class OpportunityResolver implements ValueResolverInterface
{
    public function __construct(#[Target] private QueryHandler $viewOpportunity, private Security $security)
    {
    }

    /**
     * @return list<OpportunitySheet>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        $member = $this->security->getUser();

        if (OpportunitySheet::class !== $argument->getType() || !$member instanceof User) {
            return [];
        }

        return [$this->read($member, $request->attributes->getString('id'))];
    }

    public function read(User $member, string $id): OpportunitySheet
    {
        $kept = new KeptOpportunity();
        $this->viewOpportunity->__invoke(new ViewOpportunity(memberId: $member->memberId(), opportunityId: $id), $kept);

        return $kept->opportunity ?? throw new \LogicException('The opportunity was not presented');
    }
}
