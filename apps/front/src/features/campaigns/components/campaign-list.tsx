import { Link } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { memberName } from '@/shared/lib/member-name'
import { handledIn } from '../progress'
import type { Campaign } from '../queries'
import { CampaignStatusBadge } from './campaign-status-badge'

const COLUMNS = ['name', 'status', 'channel', 'author', 'progress'] as const

/**
 * The team's campaigns, one row each: their name, status, channel, author and progress, each in its column.
 * On a phone, each row is a block: its name on its own line, the rest below it.
 */
export function CampaignList({ campaigns }: { campaigns: Campaign[] }) {
  const { t } = useTranslation()

  return (
    <table className="block w-full overflow-hidden rounded-card border bg-card text-body shadow-card md:table">
      <thead className="max-md:sr-only">
        <tr className="border-b text-left text-label text-muted-foreground uppercase">
          {COLUMNS.map((column) => (
            <th key={column} scope="col" className="px-4 py-2.5">
              {t(`campaigns.table.${column}`)}
            </th>
          ))}
        </tr>
      </thead>
      <tbody className="block md:table-row-group">
        {campaigns.map((campaign) => (
          <tr
            key={campaign.id}
            className="flex flex-wrap items-center gap-x-3 gap-y-1 border-b px-4 py-2.5 last:border-b-0 md:table-row md:h-11 md:p-0"
          >
            <td className="w-full min-w-0 md:w-2/5 md:max-w-0 md:px-4 md:py-1.5">
              <Link
                to="/campaigns/$campaignId"
                params={{ campaignId: campaign.id }}
                className="block truncate font-semibold underline-offset-4 hover:underline"
              >
                {campaign.name}
              </Link>
            </td>
            <td className="whitespace-nowrap md:px-4 md:py-1.5">
              <CampaignStatusBadge status={campaign.status} />
            </td>
            <td className="whitespace-nowrap text-muted-foreground md:px-4 md:py-1.5">
              {t(`exchanges.channels.${campaign.channel}`)}
            </td>
            <td className="whitespace-nowrap text-muted-foreground md:px-4 md:py-1.5">
              {memberName(campaign.author)}
            </td>
            <td
              className="whitespace-nowrap tabular-nums md:px-4 md:py-1.5"
              title={t('campaigns.progressLabel', {
                handled: handledIn(campaign),
                targeted: campaign.targeted,
              })}
            >
              {t('campaigns.progress', { handled: handledIn(campaign), targeted: campaign.targeted })}
            </td>
          </tr>
        ))}
      </tbody>
    </table>
  )
}
