<?php

declare(strict_types=1);

namespace App\Prospecting\Mcp;

use App\Prospecting\Input\WhoToFollowUpQuery;
use App\Prospecting\Presenter\WhoToFollowUpPresenter;
use App\Security\ToolAccess;
use App\Shared\Links;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp\ViewWhoToFollowUp;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * `GET /api/me/organizations-to-follow-up`, for an AI (ADR 0163).
 */
#[Adapts('api_me_organizations_to_follow_up')]
final readonly class ListOrganizationsToFollowUpTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        #[Target]
        private QueryHandler $viewWhoToFollowUp,
        private Links $links,
        private ClockInterface $clock,
        private ToolResults $results,
    ) {
    }

    /**
     * @param ?string $timeZone     the member's time zone, by its name (Europe/Paris). Without it, UTC applies
     * @param int     $quietForDays the days without an exchange held after which an organization without a next step is to follow up, 14 by default
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'list-organizations-to-follow-up', description: 'List the organizations of the member\'s account to follow up: those with a call marked or logged missed since their last exchange done, the oldest first, then those with no next step and no exchange held for the given days, the quietest first.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(?string $timeZone = null, int $quietForDays = ViewWhoToFollowUp::QUIET_FOR_DAYS): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $query = $this->inputs->valid(new WhoToFollowUpQuery($timeZone, $quietForDays));
        $view = new ViewWhoToFollowUp($this->access->member()->memberId(), $query->read($this->clock->now()), $query->quietForDays);
        $presenter = new WhoToFollowUpPresenter($this->links, $query->asked(), $view->at, $view->quietForDays);
        $this->viewWhoToFollowUp->__invoke($view, $presenter);

        return $this->results->of($presenter->resource);
    }
}
