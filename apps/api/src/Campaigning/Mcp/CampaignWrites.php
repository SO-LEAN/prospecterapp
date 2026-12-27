<?php

declare(strict_types=1);

namespace App\Campaigning\Mcp;

use App\Campaigning\CampaignComposition;
use App\Campaigning\CampaignResolver;
use App\Campaigning\CampaignVoter;
use App\Security\ToolAccess;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Prospecter\Core\Campaigns\Application\CampaignSheet;
use Symfony\Component\Clock\ClockInterface;

final readonly class CampaignWrites
{
    public function __construct(
        private ToolAccess $access,
        private CampaignResolver $campaigns,
        private ToolInputs $inputs,
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private CampaignComposition $campaignComposition,
        private ToolResults $results,
    ) {
    }

    /**
     * @template TInput of object
     *
     * @param TInput                                                              $input
     * @param \Closure(TInput, CampaignSheet, string, \DateTimeImmutable): object $command the endpoint's command, built from its input, for the campaign, by the member, at this moment
     *
     * @return array<string, mixed>
     */
    public function write(string $id, object $input, \Closure $command): array
    {
        return $this->answered($this->dispatched($id, $input, $command));
    }

    /**
     * @param \Closure(CampaignSheet, string, \DateTimeImmutable): object $command the endpoint's command, for the campaign, by the member, at this moment
     *
     * @return array<string, mixed>
     */
    public function change(string $id, \Closure $command): array
    {
        return $this->answered($this->changed($id, $command));
    }

    /**
     * @template TInput of object
     *
     * @param TInput                                                              $input
     * @param \Closure(TInput, CampaignSheet, string, \DateTimeImmutable): object $command
     */
    public function dispatched(string $id, object $input, \Closure $command): CampaignSheet
    {
        $campaign = $this->writable($id);
        $this->commandBus->dispatch($command($this->inputs->valid($input), $campaign, $this->access->member()->memberId(), $this->clock->now()));

        return $campaign;
    }

    /**
     * @param \Closure(CampaignSheet, string, \DateTimeImmutable): object $command
     */
    public function changed(string $id, \Closure $command): CampaignSheet
    {
        $campaign = $this->writable($id);
        $this->commandBus->dispatch($command($campaign, $this->access->member()->memberId(), $this->clock->now()));

        return $campaign;
    }

    private function writable(string $id): CampaignSheet
    {
        $campaign = $this->campaigns->read($this->access->member(), $id);
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $this->access->denyUnlessGranted(CampaignVoter::ACCESS, $campaign);
        $this->access->denyUnlessGranted(User::PERSONAL_DATA);

        return $campaign;
    }

    /**
     * @return array<string, mixed>
     */
    private function answered(CampaignSheet $campaign): array
    {
        return $this->results->of($this->campaignComposition->read($this->access->member()->memberId(), $campaign->id));
    }
}
