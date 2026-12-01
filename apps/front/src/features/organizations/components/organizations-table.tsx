import { Link } from '@tanstack/react-router'
import { CopyCheck, PanelRightOpen } from 'lucide-react'
import { type FocusEvent, Fragment, type MouseEvent, type Ref } from 'react'
import { useTranslation } from 'react-i18next'
import { useActiveRow } from '@/shared/hooks/use-active-row'
import {
  type KeyShortcut,
  type ShortcutAction,
  shortcutsIn,
  useShortcutsShown,
} from '@/shared/hooks/use-shortcuts'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import { OrganizationAvatar } from '@/shared/ui/organization-avatar'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/shared/ui/tooltip'
import { UnlocatedBadge } from '@/shared/ui/unlocated-badge'
import { localityOf } from '../locality'
import type { OrganizationInList } from '../queries'
import { OrganizationTags } from './organization-tags'

/**
 * The organization the preview shows, and the handlers that preview another organization, open the previewed
 * organization's card, and close the preview.
 */
export type Preview = {
  previewed: string | null
  onPreview: (organization: OrganizationInList) => void
  onOpen: (organization: OrganizationInList) => void
  onClose: () => void
}

/** What the member does with an organization from its row: note an exchange, plan one, or note a to-do. */
export type RowGesture = 'note' | 'plan' | 'toDo'

export type OnGesture = (gesture: RowGesture, organization: OrganizationInList) => void

/** The keys that move from row to row. */
const MOVES: Record<string, { step: number; does: ShortcutAction }> = {
  ArrowDown: { step: 1, does: 'nextLine' },
  J: { step: 1, does: 'nextLine' },
  ArrowUp: { step: -1, does: 'previousLine' },
  K: { step: -1, does: 'previousLine' },
}

const OPEN = 'Enter'
const CLOSE = 'Escape'

/** The keys of the gestures on the active row. */
const GESTURES: Record<string, { gesture: RowGesture; does: ShortcutAction }> = {
  L: { gesture: 'note', does: 'note' },
  P: { gesture: 'plan', does: 'plan' },
  A: { gesture: 'toDo', does: 'toDo' },
}

/** The keys a row's preview button answers to, as the help lists them: the moves, opening, closing the preview. */
export const ORGANIZATIONS_TABLE_SHORTCUTS: readonly KeyShortcut[] = [
  ...shortcutsIn(MOVES),
  ...shortcutsIn({ [OPEN]: { does: 'previewThenOpen' }, [CLOSE]: { does: 'closePreview' } }),
  ...shortcutsIn(GESTURES),
]

/** The keys the table reads. */
const KEYS = [...Object.keys(MOVES), OPEN, CLOSE, ...Object.keys(GESTURES)]

/** The same keys, as `aria-keyshortcuts` names them. */
const PREVIEW_KEYS = ORGANIZATIONS_TABLE_SHORTCUTS.flatMap(({ keys }) => keys).join(' ')

type Props = { organizations: OrganizationInList[]; preview: Preview; onGesture: OnGesture }

/**
 * A click previews a row the member sees, even partly: the list stays where it is. A key brings the row it moves to
 * into view instead.
 */
const WHERE_THE_LIST_IS: FocusOptions = { preventScroll: true }

/** The organizations found, one dense row each: what the search's answer holds, nothing more. */
export function OrganizationsTable({ organizations, preview, onGesture }: Props) {
  const { t } = useTranslation()
  useShortcutsShown(ORGANIZATIONS_TABLE_SHORTCUTS)
  const rows = useActiveRow<HTMLButtonElement>(organizations.length, {
    keys: KEYS,
    focusesTheFirstRow: true,
    follows: organizations.findIndex((organization) => organization.id === preview.previewed),
    onKey: (key, active) => {
      const move = MOVES[key]
      const gesture = GESTURES[key]
      const organization = organizations[active]
      if (move) moveTo(active + move.step)
      else if (key === OPEN && organization) openTheActive(organization, active)
      else if (key === CLOSE) preview.onClose()
      else if (gesture && organization) onGesture(gesture.gesture, organization)
    },
  })
  /** Previews the active organization, or opens its card once the preview shows it. */
  const openTheActive = (organization: OrganizationInList, active: number) => {
    if (preview.previewed === organization.id) preview.onOpen(organization)
    else previewAt(active)
  }
  /** Activates another row, whose organization the preview shows while it is open. */
  const moveTo = (index: number) => {
    if (preview.previewed) previewAt(index)
    else rows.holderAt(index)?.focus()
  }
  /**
   * Previews the organization of a row, whose button takes the focus, so that the keys act from there. The browser
   * scrolls the button into view, unless the focus options prevent it.
   */
  const previewAt = (index: number, focus?: FocusOptions) => {
    const organization = organizations[index]
    if (!organization) return
    rows.holderAt(index)?.focus(focus)
    preview.onPreview(organization)
  }

  return (
    <table className="block w-full overflow-hidden rounded-card border bg-card text-body shadow-card md:table">
      <thead className="max-md:sr-only">
        <tr className="border-b text-left text-label text-muted-foreground uppercase">
          <th scope="col" className="px-4 py-2.5">
            {t('organizations.table.organization')}
          </th>
          <th scope="col" className="px-4 py-2.5">
            {t('organizations.table.locality')}
          </th>
          <th scope="col" className="px-4 py-2.5">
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
            active={index === rows.active}
            onActivate={() => rows.activate(index)}
            onPointerEnter={() => rows.pointAt(index)}
            previewing={{
              previewed: preview.previewed === organization.id,
              buttonRef: rows.holds(index),
              onPreview: () => previewAt(index, WHERE_THE_LIST_IS),
            }}
          />
        ))}
      </tbody>
    </table>
  )
}

/**
 * The preview button's tooltip shows on hover only. The keys move the focus from row to row, where a tooltip would
 * cover the next rows and take Escape from the preview. Its name already says what it does to a screen reader.
 */
const keepTheTooltipClosed = (event: FocusEvent) => event.preventDefault()

/**
 * The tooltip's trigger would give its own slot to the button. The button keeps its slot, which the phone's rule reads
 * to make it a touch target (`app/styles.css`).
 */
const THE_BUTTON_SLOT = { 'data-slot': 'button' }

/** A click on a link or a button of a row does what that control does, and opens no preview. */
const isOnAControl = (event: MouseEvent) =>
  event.target instanceof Element && event.target.closest('a, button') !== null

/** How a row previews its organization: from a click on it, or from its button, which answers the keys. */
type Previewing = {
  previewed: boolean
  buttonRef: Ref<HTMLButtonElement>
  onPreview: () => void
}

type RowProps = {
  organization: OrganizationInList
  /** The row the keys act on. */
  active: boolean
  onActivate: () => void
  onPointerEnter: () => void
  previewing: Previewing
}

function OrganizationRow({ organization, active, onActivate, onPointerEnter, previewing }: RowProps) {
  const { t } = useTranslation()

  return (
    <tr
      data-active={active || undefined}
      data-previewed={previewing.previewed || undefined}
      className="flex flex-wrap items-center gap-x-3 gap-y-1 border-b px-4 py-2.5 transition-colors duration-120 last:border-b-0 data-active:bg-accent/60 data-previewed:bg-accent md:table-row md:h-11 md:p-0"
      onClick={(event) => !isOnAControl(event) && previewing.onPreview()}
      onFocus={onActivate}
      onPointerEnter={onPointerEnter}
    >
      <td className="w-full min-w-0 md:w-2/5 md:max-w-0 md:px-4 md:py-1.5">
        <span className="flex min-w-0 items-center gap-3">
          <OrganizationAvatar
            id={organization.id}
            name={organization.name}
            logoUrl={organization.logo?.smallUrl}
            className="size-7 rounded-chip"
          />
          <Link
            tabIndex={active ? 0 : -1}
            to="/organizations/$organizationId"
            params={{ organizationId: organization.id }}
            className="min-w-0 truncate font-semibold underline-offset-4 hover:underline"
          >
            {organization.name}
          </Link>
        </span>
      </td>
      <td className="max-w-full truncate pl-10 text-muted-foreground md:w-1/5 md:max-w-0 md:px-4 md:py-1.5">
        {localityOf(organization)}
      </td>
      <td className="w-full pl-10 has-[ul:empty]:hidden md:w-auto md:px-4 md:py-1.5 md:has-[ul:empty]:table-cell">
        <OrganizationTags name={organization.name} tags={organization.tags} />
      </td>
      <td className="pl-10 empty:hidden md:px-4 md:py-1.5">
        <span className="flex flex-wrap gap-1.5">
          <PossibleDuplicateFlag organization={organization} active={active} />
          {isUnlocated(organization) && <UnlocatedBadge />}
        </span>
      </td>
      <td className="md:px-4 md:py-1.5">
        <Tooltip>
          <TooltipTrigger asChild {...THE_BUTTON_SLOT} onFocus={keepTheTooltipClosed}>
            <Button
              ref={previewing.buttonRef}
              variant="ghost"
              size="icon-sm"
              tabIndex={active ? 0 : -1}
              aria-pressed={previewing.previewed}
              aria-keyshortcuts={PREVIEW_KEYS}
              aria-label={t('organizations.table.previewOf', { name: organization.name })}
              onClick={previewing.onPreview}
            >
              <PanelRightOpen aria-hidden />
            </Button>
          </TooltipTrigger>
          <TooltipContent side="left">{t('organizations.table.preview')}</TooltipContent>
        </Tooltip>
      </td>
    </tr>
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
