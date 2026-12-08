import { useQuery, useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, useNavigate } from '@tanstack/react-router'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { CardNameInTheBreadcrumb } from '@/app/layout/breadcrumb'
import { CampaignEnded } from '@/features/campaigns/components/campaign-ended'
import { CampaignForm } from '@/features/campaigns/components/campaign-form'
import { CampaignMenu } from '@/features/campaigns/components/campaign-menu'
import { CampaignPace } from '@/features/campaigns/components/campaign-pace'
import { CampaignRecipients } from '@/features/campaigns/components/campaign-recipients'
import { CampaignRun } from '@/features/campaigns/components/campaign-run'
import { CampaignStatusBadge } from '@/features/campaigns/components/campaign-status-badge'
import { CampaignSummary } from '@/features/campaigns/components/campaign-summary'
import { CampaignTarget } from '@/features/campaigns/components/campaign-target'
import { FreezeCampaign } from '@/features/campaigns/components/freeze-campaign'
import { StartCampaign } from '@/features/campaigns/components/start-campaign'
import { useReviseCampaign } from '@/features/campaigns/mutations'
import {
  type Campaign,
  campaignQuery,
  campaignRecipientsQuery,
  campaignsQuery,
} from '@/features/campaigns/queries'
import { revisionOf } from '@/features/campaigns/schema'
import { useLiveTarget } from '@/features/campaigns/use-live-target'
import { TagsFilter } from '@/features/tags/components/tags-filter'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { searchOfTags, taggedContactSlicesQuery } from '@/shared/api/tagged-contacts'
import { memberName } from '@/shared/lib/member-name'
import { notFoundWhenTheApiSaysSo, uuidParams } from '@/shared/lib/route-params'
import { Badge } from '@/shared/ui/badge'
import { Card, CardContent } from '@/shared/ui/card'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

/**
 * A campaign. Its form is on the left, and the member revises it as a whole while it carries `revise`. The campaign
 * list gives the variables its message can hold. On the right, a draft shows the contacts it targets as the member
 * types, until the draft is frozen. A frozen campaign's recipients change by hand, but its channel and its tags no
 * longer change. Nothing changes in a started campaign: the member runs it recipient after recipient (ADR 0145), and
 * reads its progress beside its daily cap. A stopped or ended campaign is read-only, and an ended one says so. The API
 * renders the saved message for the hovered contact (ADR 0144).
 */
export const Route = createFileRoute('/_app/campaigns/$campaignId')({
  params: uuidParams('campaignId'),
  loader: async ({ context, params }) => {
    const [campaign] = await Promise.all([
      ensureSharedQueryData(context.queryClient, campaignQuery(params.campaignId)).catch(
        notFoundWhenTheApiSaysSo,
      ),
      ensureSharedQueryData(context.queryClient, campaignsQuery()),
    ])
    if (campaign._links.recipients) {
      void context.queryClient.prefetchQuery(campaignRecipientsQuery(campaign.id))
    } else {
      void context.queryClient.prefetchInfiniteQuery(
        taggedContactSlicesQuery(searchOfTags(campaign.targetedTags)),
      )
    }
  },
  pendingComponent: () => <PageSkeleton rows={6} />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: CampaignPage,
  staticData: { nameInTheBreadcrumb: TheCampaignsName },
})

function TheCampaignsName() {
  const { campaignId } = Route.useParams()
  const { data: campaign } = useQuery(campaignQuery(campaignId))

  return <CardNameInTheBreadcrumb name={campaign?.name} />
}

function CampaignPage() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const { campaignId } = Route.useParams()
  const { data: campaign } = useSuspenseQuery(campaignQuery(campaignId))

  return (
    <div className="space-y-6">
      <PageHeader
        title={campaign.name}
        description={
          <span className="flex flex-wrap items-center gap-x-3 gap-y-1">
            <CampaignStatusBadge status={campaign.status} />
            <Badge variant="outline">{t(`exchanges.channels.${campaign.channel}`)}</Badge>
            <span>{t('campaigns.promise', { name: memberName(campaign.author) })}</span>
          </span>
        }
        actions={
          <div className="flex items-center gap-2">
            <FreezeCampaign campaign={campaign} />
            <StartCampaign campaign={campaign} />
            <CampaignMenu
              campaign={campaign}
              onDiscarded={() => navigate({ to: '/campaigns', replace: true })}
            />
          </div>
        }
      />
      <CampaignPace campaign={campaign} />
      <CampaignInItsState campaign={campaign} />
    </div>
  )
}

function CampaignInItsState({ campaign }: { campaign: Campaign }) {
  if (!campaign._links.recipients && !campaign._links.revise) {
    return <DraftToRead key="draftToRead" campaign={campaign} />
  }
  if (!campaign._links.recipients) {
    return <DraftCampaign key="draft" campaign={campaign} />
  }
  if (!campaign._links.revise) {
    return <StartedCampaign key="started" campaign={campaign} />
  }
  return <FrozenCampaign key="frozen" campaign={campaign} />
}

function DraftCampaign({ campaign }: { campaign: Campaign }) {
  const { t } = useTranslation()
  const target = useLiveTarget(campaign.tags, campaign.channel)
  const revise = useReviseCampaign()
  const [changed, setChanged] = useState(false)
  const messageVariables = useMessageVariables()

  return (
    <div className="grid gap-6 lg:grid-cols-2">
      <Card>
        <CardContent>
          <CampaignForm
            values={revisionOf(campaign)}
            messageVariables={messageVariables}
            submitLabel={t('common.save')}
            tagsField={(chosen, onChange) => <TagsFilter chosen={chosen} onChange={onChange} />}
            onChanged={setChanged}
            onTargetingChange={target.follow}
            onSubmit={(body) => revise.mutateAsync({ link: campaign._links.revise, body })}
          />
        </CardContent>
      </Card>
      <CampaignTarget target={target} campaignId={campaign.id} changed={changed} />
    </div>
  )
}

/** A draft that the member may not revise: its summary, beside the contacts it targets. */
function DraftToRead({ campaign }: { campaign: Campaign }) {
  const target = useLiveTarget(campaign.tags, campaign.channel)

  return (
    <div className="grid gap-6 lg:grid-cols-2">
      <CampaignSummary campaign={campaign} />
      <CampaignTarget target={target} campaignId={campaign.id} changed={false} />
    </div>
  )
}

function FrozenCampaign({ campaign }: { campaign: Campaign }) {
  const { t } = useTranslation()
  const revise = useReviseCampaign()
  const [changed, setChanged] = useState(false)
  const messageVariables = useMessageVariables()

  return (
    <div className="grid gap-6 lg:grid-cols-2">
      <Card>
        <CardContent>
          <CampaignForm
            values={revisionOf(campaign)}
            messageVariables={messageVariables}
            submitLabel={t('common.save')}
            searchFrozen
            tagsField={(chosen) => (
              <ul aria-label={t('campaigns.fields.tags')} className="flex flex-wrap gap-1.5">
                {chosen.map((tag) => (
                  <li key={tag}>
                    <Badge variant="secondary">{tag}</Badge>
                  </li>
                ))}
              </ul>
            )}
            onChanged={setChanged}
            onSubmit={(body) => revise.mutateAsync({ link: campaign._links.revise, body })}
          />
        </CardContent>
      </Card>
      <CampaignRecipients campaign={campaign} changed={changed} />
    </div>
  )
}

function StartedCampaign({ campaign }: { campaign: Campaign }) {
  if (campaign.status === 'started') {
    return <CampaignRun campaign={campaign} />
  }
  return (
    <div className="grid gap-6 lg:grid-cols-2">
      <div className="space-y-4">
        {campaign.status === 'ended' && <CampaignEnded />}
        <CampaignSummary campaign={campaign} />
      </div>
      <CampaignRecipients campaign={campaign} changed={false} />
    </div>
  )
}

/** The variables a message can hold, which the campaign list gives. */
function useMessageVariables() {
  return useSuspenseQuery(campaignsQuery()).data.messageVariables
}
