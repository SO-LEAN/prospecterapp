import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, useNavigate } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { accountQuery } from '@/features/account/queries'
import { CampaignForm } from '@/features/campaigns/components/campaign-form'
import { CampaignTarget } from '@/features/campaigns/components/campaign-target'
import { usePrepareCampaign } from '@/features/campaigns/mutations'
import { campaignsQuery } from '@/features/campaigns/queries'
import { newCampaign } from '@/features/campaigns/schema'
import { useLiveTarget } from '@/features/campaigns/use-live-target'
import { TagsFilter } from '@/features/tags/components/tags-filter'
import type { Link } from '@/shared/api/commands'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { useGoBack } from '@/shared/hooks/use-go-back'
import { Card, CardContent } from '@/shared/ui/card'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

/**
 * The form opens while my account offers to prepare a campaign (ADR 0250). Otherwise the page says that the member may
 * not prepare one, without reading the campaigns list. The form reads that list for its message's variables.
 */
export const Route = createFileRoute('/_app/campaigns/new')({
  loader: async ({ context }) => {
    const account = await ensureSharedQueryData(context.queryClient, accountQuery())
    if (account._links.prepare) await ensureSharedQueryData(context.queryClient, campaignsQuery())
  },
  pendingComponent: () => <PageSkeleton rows={4} />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: NewCampaign,
})

function NewCampaign() {
  const { t } = useTranslation()
  const { data: account } = useSuspenseQuery(accountQuery())

  if (!account._links.prepare) {
    return (
      <div className="space-y-6">
        <PageHeader title={t('campaigns.new.title')} />
        <p className="text-muted-foreground text-sm">{t('campaigns.new.mayNot')}</p>
      </div>
    )
  }

  return <CampaignPreparation prepare={account._links.prepare} />
}

/**
 * A campaign prepared as a draft. Its form sits on a card, on the left. On the right, the page shows the contacts it
 * targets as the member types. The message's preview comes once the campaign is prepared, on its own page: the core
 * renders the saved message, never the screen.
 */
function CampaignPreparation({ prepare }: { prepare: Link }) {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const cancel = useGoBack(() => navigate({ to: '/campaigns', replace: true }))
  const preparation = usePrepareCampaign()
  const { data: campaigns } = useSuspenseQuery(campaignsQuery())
  const empty = newCampaign()
  const target = useLiveTarget(empty.tags, empty.channel)

  return (
    <div className="space-y-6">
      <PageHeader title={t('campaigns.new.title')} />
      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardContent>
            <CampaignForm
              values={empty}
              messageVariables={campaigns.messageVariables}
              submitLabel={t('campaigns.new.submit')}
              withDailyCap
              onCancel={cancel}
              tagsField={(chosen, onChange) => <TagsFilter chosen={chosen} onChange={onChange} />}
              onTargetingChange={target.follow}
              onSubmit={async (body) => {
                const campaign = await preparation.mutateAsync({ link: prepare, body })
                await navigate({
                  to: '/campaigns/$campaignId',
                  params: { campaignId: campaign.id },
                  replace: true,
                })
              }}
            />
          </CardContent>
        </Card>
        <div className="space-y-2">
          <CampaignTarget target={target} changed={false} />
          <p className="text-muted-foreground text-sm">{t('campaigns.target.beforePreparing')}</p>
        </div>
      </div>
    </div>
  )
}
