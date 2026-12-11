<?php

declare(strict_types=1);

namespace App\Opportunities;

use App\Security\User;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunity\ConsultOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunity\KeptOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

/**
 * Reads the route's opportunity in the signed-in member's account, for its voter (ADR 0081). Another account's
 * opportunity is unknown there.
 */
final readonly class OpportunityResolver implements ValueResolverInterface
{
    public function __construct(#[Target] private QueryHandler $consultOpportunity, private Security $security)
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

    /** The opportunity with this id in the member's account. The core refuses another account's as unknown. */
    public function read(User $member, string $id): OpportunitySheet
    {
        $kept = new KeptOpportunity();
        $this->consultOpportunity->__invoke(new ConsultOpportunity(memberId: $member->memberId(), opportunityId: $id), $kept);

        return $kept->opportunity ?? throw new \LogicException('The opportunity was not presented');
    }
}
