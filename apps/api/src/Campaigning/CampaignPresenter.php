<?php

declare(strict_types=1);

namespace App\Campaigning;

use App\Campaigning\Resource\CampaignLinksResource;
use App\Security\IntentLinks;
use App\Security\User;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;
use Prospecter\Core\Campaigns\Application\Campaign\CampaignDetail;
use Prospecter\Core\Campaigns\Application\Campaign\ViewCampaign\ViewCampaignOutput;
use Prospecter\Core\Campaigns\Application\CampaignSheet;

final class CampaignPresenter implements ViewCampaignOutput
{
    private const string TAG_MARK = '#';

    public private(set) CampaignDetail $campaign;

    public private(set) CampaignLinksResource $links;

    public function __construct(
        private readonly Links $routes,
        private readonly IntentLinks $intentLinks,
    ) {
    }

    public function present(CampaignDetail $campaign): void
    {
        $this->campaign = $campaign;
        $this->links = $this->linksOf($campaign->sheet);
    }

    public function linksOf(CampaignSheet $campaign): CampaignLinksResource
    {
        return new CampaignLinksResource(
            self: $this->routes->to('api_campaigns_show', ['id' => $campaign->id]),
            revise: $this->offered($campaign, 'ReviseCampaign', 'api_campaigns_revise'),
            discard: $this->offered($campaign, 'DiscardCampaign', 'api_campaigns_discard'),
            freeze: $this->offered($campaign, 'FreezeCampaign', 'api_campaigns_freeze'),
            addRecipient: $this->offered($campaign, 'AddRecipients', 'api_campaigns_add_recipient'),
            addRecipientsByTags: $this->offered($campaign, 'AddRecipients', 'api_campaigns_add_recipients_by_tags'),
            start: $this->offered($campaign, 'StartCampaign', 'api_campaigns_start'),
            stop: $this->offered($campaign, 'StopCampaign', 'api_campaigns_stop'),
            setDailyCap: $this->offered($campaign, 'SetDailyCap', 'api_campaigns_set_daily_cap'),
            target: $campaign->followsTheTags ? $this->routes->to('api_contacts_search_by_tags', ['tags' => implode(',', array_map(self::nameOf(...), $campaign->targetedTags))]) : null,
            recipients: $campaign->followsTheTags ? null : $this->routes->to('api_campaigns_recipients', ['id' => $campaign->id]),
        );
    }

    private function offered(CampaignSheet $campaign, string $intent, string $route): ?LinkResource
    {
        return $this->intentLinks->shows($intent, $campaign->possibleIntents, User::PERSONAL_DATA) ? $this->routes->to($route, ['id' => $campaign->id]) : null;
    }

    private static function nameOf(string $tag): string
    {
        return ltrim($tag, self::TAG_MARK);
    }
}
