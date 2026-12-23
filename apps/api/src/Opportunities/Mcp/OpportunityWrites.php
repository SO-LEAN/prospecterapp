<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Opportunities\OpportunityComposition;
use App\Opportunities\OpportunityResolver;
use App\Opportunities\OpportunityVoter;
use App\Security\ToolAccess;
use App\Shared\CommandBus;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Symfony\Component\Clock\ClockInterface;

final readonly class OpportunityWrites
{
    public function __construct(
        private ToolAccess $access,
        private OpportunityResolver $opportunities,
        private ToolInputs $inputs,
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private OpportunityComposition $composition,
        private ToolResults $results,
    ) {
    }

    /**
     * @template TInput of object
     *
     * @param TInput                                                                 $input
     * @param \Closure(TInput, OpportunitySheet, string, \DateTimeImmutable): object $command built from its input, for the opportunity, by the member, at this moment
     *
     * @return array<string, mixed>
     */
    public function write(string $id, object $input, \Closure $command): array
    {
        $opportunity = $this->writable($id);
        $this->commandBus->dispatch($command($this->inputs->valid($input), $opportunity, $this->access->member()->memberId(), $this->clock->now()));

        return $this->answered($opportunity);
    }

    /**
     * @param \Closure(OpportunitySheet, string, \DateTimeImmutable): object $command
     *
     * @return array<string, mixed>
     */
    public function change(string $id, \Closure $command): array
    {
        return $this->answered($this->changed($id, $command));
    }

    /**
     * @param \Closure(OpportunitySheet, string, \DateTimeImmutable): object $command
     */
    public function changed(string $id, \Closure $command): OpportunitySheet
    {
        $opportunity = $this->writable($id);
        $this->commandBus->dispatch($command($opportunity, $this->access->member()->memberId(), $this->clock->now()));

        return $opportunity;
    }

    private function writable(string $id): OpportunitySheet
    {
        $opportunity = $this->opportunities->read($this->access->member(), $id);
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $this->access->denyUnlessGranted(OpportunityVoter::ACCESS, $opportunity);

        return $opportunity;
    }

    /**
     * @return array<string, mixed>
     */
    private function answered(OpportunitySheet $opportunity): array
    {
        return $this->results->of($this->composition->read($this->access->member()->memberId(), $opportunity->id));
    }
}
