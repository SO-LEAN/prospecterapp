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

/**
 * What every tool that changes an opportunity does as its endpoint does: it reads the opportunity, checks the access,
 * validates the input, dispatches the command and answers with the fresh opportunity (ADR 0163).
 */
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
     * @param TInput                                                                 $input   the endpoint's input
     * @param \Closure(TInput, OpportunitySheet, string, \DateTimeImmutable): object $command the endpoint's command, built from its input, for the opportunity, by the member, at this moment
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
     * It does the same as write() for an endpoint without an input.
     *
     * @param \Closure(OpportunitySheet, string, \DateTimeImmutable): object $command
     *
     * @return array<string, mixed>
     */
    public function change(string $id, \Closure $command): array
    {
        return $this->answered($this->changed($id, $command));
    }

    /**
     * Dispatches the command and returns the opportunity it read.
     *
     * @param \Closure(OpportunitySheet, string, \DateTimeImmutable): object $command
     */
    public function changed(string $id, \Closure $command): OpportunitySheet
    {
        $opportunity = $this->writable($id);
        $this->commandBus->dispatch($command($opportunity, $this->access->member()->memberId(), $this->clock->now()));

        return $opportunity;
    }

    /**
     * Reads the opportunity. It refuses the member unless they are a prospector of its account.
     */
    private function writable(string $id): OpportunitySheet
    {
        $opportunity = $this->opportunities->read($this->access->member(), $id);
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $this->access->denyUnlessGranted(OpportunityVoter::ACCESS, $opportunity);

        return $opportunity;
    }

    /**
     * @return array<string, mixed> the opportunity as the screen then reads it
     */
    private function answered(OpportunitySheet $opportunity): array
    {
        return $this->results->of($this->composition->read($this->access->member()->memberId(), $opportunity->id));
    }
}
