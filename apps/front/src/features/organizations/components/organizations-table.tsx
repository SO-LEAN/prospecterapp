import { Link } from '@tanstack/react-router'
import { BellRing, CopyCheck, ListTodo, type LucideIcon, Users } from 'lucide-react'
import { Fragment } from 'react'
import { useTranslation } from 'react-i18next'
import {
  type RowGesture as AnyRowGesture,
  isOnAControl,
  isOnALink,
  type OnRowGesture,
  PREVIEWED_ROWS_SHORTCUTS,
  type Previewing,
  type Preview as PreviewOfARow,
  usePreviewedRows,
} from '@/shared/hooks/use-previewed-rows'
import { cn } from '@/shared/lib/utils'
import { Badge } from '@/shared/ui/badge'
import { LastExchange } from '@/shared/ui/event/exchange-on-its-day'
import { OrganizationAvatar } from '@/shared/ui/organization-avatar'
import { PreviewButton } from '@/shared/ui/preview-button'
import { TemperatureDot } from '@/shared/ui/temperature-badge'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/shared/ui/tooltip'
import { UnlocatedBadge } from '@/shared/ui/unlocated-badge'
import { localityOf } from '../locality'
import type { OrganizationInList } from '../queries'
import { NextStep, ProspectingStatus } from './follow-up'
import { OrganizationTags } from './organization-tags'

/**
 * The organization the preview shows, and the handlers that preview another organization, open the previewed
 * organization's card, and close the preview.
 */
export type Preview = PreviewOfARow<OrganizationInList>

/** What the member does with an organization from its row: note an exchange, plan one, or note a to-do. */
export type RowGesture = AnyRowGesture

export type OnGesture = OnRowGesture<OrganizationInList>

/** The keys a row's preview button answers to, as the help lists them: the moves, opening, closing the preview. */
export const ORGANIZATIONS_TABLE_SHORTCUTS = PREVIEWED_ROWS_SHORTCUTS

type Props = {
  organizations: OrganizationInList[]
  /** The organizations to follow up, by their id, as the core lists them. None by default. */
  toFollowUp?: ReadonlySet<string>
  preview: Preview
  onGesture: OnGesture
}

/**
 * The columns a computer leaves out while the list is narrower than its columns need, as beside the preview: the
 * follow-up and the flags matter more there. A phone shows every row as a block, and keeps them.
 */
const FOLDED_WHEN_NARROW = 'md:@max-[60rem]:hidden'

/**
 * A cell a phone leaves out when it holds nothing, since each row is a block there. A computer keeps it: a table row
 * without it would move the next cells under the wrong columns.
 */
const LEFT_OUT_WHEN_EMPTY_ON_A_PHONE = 'max-md:empty:hidden'

/**
 * The cells' margins while the list is narrower than its columns need, as beside the preview: narrower than a computer's
 * usual ones, so that the columns left fit beside it.
 */
const TIGHTER_WHEN_NARROW = 'md:@max-[60rem]:[&_td]:px-2.5 md:@max-[60rem]:[&_th]:px-2.5'

/**
 * The words a flag leaves to its tooltip while the list is narrower than its columns need, as beside the preview: its
 * icon alone keeps the row at 44 px. A screen reader still reads them.
 */
const LEFT_TO_THE_TOOLTIP_WHEN_NARROW = 'md:@max-[60rem]:sr-only'

const NONE: ReadonlySet<string> = new Set()

/** The organizations found, one dense row each: what the search's answer holds, nothing more. */
export function OrganizationsTable({ organizations, toFollowUp = NONE, preview, onGesture }: Props) {
  const { t } = useTranslation()
  const rows = usePreviewedRows(organizations, { preview, onGesture })

  return (
    <div className="@container">
      <table
        className={cn(
          'block w-full overflow-hidden rounded-card border bg-card text-body shadow-card md:table',
          TIGHTER_WHEN_NARROW,
        )}
      >
        <thead className="max-md:sr-only">
          <tr className="border-b text-left text-label text-muted-foreground uppercase">
            <th scope="col" className="px-4 py-2.5">
              {t('organizations.table.organization')}
            </th>
            <th scope="col" className="px-4 py-2.5">
              {t('organizations.table.status')}
            </th>
            <th scope="col" className="px-4 py-2.5">
              {t('organizations.table.lastExchange')}
            </th>
            <th scope="col" className="px-4 py-2.5">
              {t('organizations.table.nextStep')}
            </th>
            <th scope="col" className="px-4 py-2.5">
              {t('organizations.table.openToDos')}
            </th>
            <th scope="col" className={cn('px-4 py-2.5', FOLDED_WHEN_NARROW)}>
              {t('organizations.table.contacts')}
            </th>
            <th scope="col" className={cn('px-4 py-2.5', FOLDED_WHEN_NARROW)}>
              {t('organizations.table.tags')}
            </th>
            <th scope="col" className="px-4 py-2.5">
              {t('organizations.table.flags')}
            </th>
            <th scope="col" className="px-4 py-2.5">
              <span className="sr-only">{t('organizations.table.preview')}</span>
            </th>
          </tr>
        </thead>
        <tbody className="block md:table-row-group">
          {organizations.map((organization, index) => (
            <OrganizationRow
              key={organization.id}
              organization={organization}
              toFollowUp={toFollowUp.has(organization.id)}
              {...rows.rowAt(index)}
            />
          ))}
        </tbody>
      </table>
    </div>
  )
}

type RowProps = {
  organization: OrganizationInList
  toFollowUp: boolean
  /** The row the keys act on. */
  active: boolean
  onActivate: () => void
  onPointerEnter: () => void
  /** Chooses the row, as following one of its links does. */
  onChoose: () => void
  previewing: Previewing
}

function OrganizationRow({
  organization,
  toFollowUp,
  active,
  onActivate,
  onPointerEnter,
  onChoose,
  previewing,
}: RowProps) {
  const { t } = useTranslation()

  return (
    <tr
      data-active={active || undefined}
      data-previewed={previewing.previewed || undefined}
      className="flex flex-wrap items-center gap-x-3 gap-y-1 border-b px-4 py-2.5 transition-colors duration-120 last:border-b-0 data-active:bg-accent/60 data-previewed:bg-accent md:table-row md:h-11 md:p-0"
      onClickCapture={(event) => isOnALink(event) && onChoose()}
      onClick={(event) => !isOnAControl(event) && previewing.onPreview()}
      onFocus={onActivate}
      onPointerEnter={onPointerEnter}
    >
      <td className="w-full min-w-0 md:w-1/3 md:max-w-0 md:px-4 md:py-1">
        <span className="flex min-w-0 items-center gap-3">
          <OrganizationAvatar
            id={organization.id}
            name={organization.name}
            logoUrl={organization.logo?.smallUrl}
            className="size-7 shrink-0 rounded-chip"
          />
          <span className="flex min-w-0 flex-col">
            <span className="flex min-w-0 items-center gap-1.5">
              <Link
                tabIndex={active ? 0 : -1}
                to="/organizations/$organizationId"
                params={{ organizationId: organization.id }}
                className="min-w-0 truncate font-semibold leading-5 underline-offset-4 hover:underline"
              >
                {organization.name}
              </Link>
              {organization.followUp && <TemperatureDot temperature={organization.followUp.temperature} />}
            </span>
            <span className="truncate text-muted-foreground text-xs leading-4 empty:hidden">
              {localityOf(organization)}
            </span>
          </span>
        </span>
      </td>
      <td className={cn('pl-10 md:px-4 md:py-1.5', LEFT_OUT_WHEN_EMPTY_ON_A_PHONE)}>
        <ProspectingStatus followUp={organization.followUp} flag={toFollowUp && <ToFollowUpFlag />} />
      </td>
      <td className={cn('pl-10 md:px-4 md:py-1', LEFT_OUT_WHEN_EMPTY_ON_A_PHONE)}>
        <LastExchange exchange={organization.followUp?.lastExchange} />
      </td>
      <td className={cn('pl-10 md:px-4 md:py-1', LEFT_OUT_WHEN_EMPTY_ON_A_PHONE)}>
        <NextStep followUp={organization.followUp} />
      </td>
      <td className={cn('pl-10 md:px-4 md:py-1.5', LEFT_OUT_WHEN_EMPTY_ON_A_PHONE)}>
        <Count icon={ListTodo} count={organization.followUp?.openToDos} />
      </td>
      <td className={cn('pl-10 md:px-4 md:py-1.5', FOLDED_WHEN_NARROW)}>
        <Count icon={Users} count={organization.contacts} />
      </td>
      <td
        className={cn(
          'w-full pl-10 max-md:has-[ul:empty]:hidden md:w-auto md:px-4 md:py-1.5',
          FOLDED_WHEN_NARROW,
        )}
      >
        <OrganizationTags name={organization.name} tags={organization.tags} />
      </td>
      <td className="pl-10 empty:hidden md:px-4 md:py-1.5">
        <span className="flex flex-wrap gap-1.5">
          <PossibleDuplicateFlag organization={organization} active={active} />
          {isUnlocated(organization) && <UnlocatedBadge />}
        </span>
      </td>
      <td className="md:px-4 md:py-1.5">
        <PreviewButton
          previewing={previewing}
          label={t('organizations.table.previewOf', { name: organization.name })}
          tooltip={t('organizations.table.preview')}
          tabIndex={active ? 0 : -1}
        />
      </td>
    </tr>
  )
}

/** The organization is one the core lists to follow up: quiet too long, or a call planned with it was missed. */
function ToFollowUpFlag() {
  const { t } = useTranslation()

  return (
    <Tooltip>
      <TooltipTrigger asChild>
        <Badge variant="outline" className="border-warning bg-warning/15">
          <BellRing className="text-warning" aria-hidden />
          <span className={LEFT_TO_THE_TOOLTIP_WHEN_NARROW}>{t('organizations.table.toFollowUp')}</span>
        </Badge>
      </TooltipTrigger>
      <TooltipContent>{t('organizations.table.toFollowUp')}</TooltipContent>
    </Tooltip>
  )
}

/**
 * Shows a count, or nothing when the search does not give it. On a phone, where the column has no header, an icon names
 * the count.
 */
function Count({ icon: Icon, count }: { icon: LucideIcon; count?: number }) {
  if (count === undefined) return null

  return (
    <span className="flex items-center gap-1.5 tabular-nums">
      <Icon aria-hidden className="size-3.5 text-muted-foreground md:hidden" />
      {count}
    </span>
  )
}

/** The organizations it resembles, each linked to its card. Their links join the tab order with their active row. */
function PossibleDuplicateFlag({
  organization,
  active,
}: {
  organization: OrganizationInList
  active: boolean
}) {
  const { t } = useTranslation()

  if (organization.possibleDuplicates.length === 0) {
    return null
  }

  return (
    <Badge variant="outline" className="max-w-full whitespace-normal border-warning bg-warning/15">
      <CopyCheck className="text-warning" aria-hidden />
      {t('organizations.possibleDuplicates.flag')}{' '}
      {organization.possibleDuplicates.map((duplicate, index) => (
        <Fragment key={duplicate.id}>
          {index > 0 && ', '}
          <Link
            tabIndex={active ? 0 : -1}
            to="/organizations/$organizationId"
            params={{ organizationId: duplicate.id }}
            className="underline-offset-4 hover:underline"
          >
            {duplicate.name}
          </Link>
        </Fragment>
      ))}
    </Badge>
  )
}

/** It has an address, but the geocoder found no place for it. */
function isUnlocated(organization: OrganizationInList) {
  return localityOf(organization) !== '' && !organization.location
}
