import { Link } from '@tanstack/react-router'
import { CopyCheck } from 'lucide-react'
import { Fragment, type Ref, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import {
  inADialog,
  isTyping,
  type KeyShortcut,
  keyNamed,
  type ShortcutAction,
  shortcutsIn,
  useKeysReadBy,
  useShortcutsShown,
} from '@/shared/hooks/use-shortcuts'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import { Kbd } from '@/shared/ui/kbd'
import { UnlocatedBadge } from '@/shared/ui/unlocated-badge'
import { localityOf } from '../locality'
import type { OrganizationInList } from '../queries'
import { OrganizationAvatar } from './organization-avatar'
import { OrganizationTags } from './organization-tags'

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

/** The key that opens the active row's card, as its link does. */
const OPEN: Record<string, { does: ShortcutAction }> = { Enter: { does: 'open' } }

/** The keys of the gestures on the active row. */
const GESTURES: Record<string, { gesture: RowGesture; does: ShortcutAction }> = {
  L: { gesture: 'note', does: 'note' },
  P: { gesture: 'plan', does: 'plan' },
  A: { gesture: 'toDo', does: 'toDo' },
}

/** The same keys, as the help lists them. */
export const ORGANIZATIONS_TABLE_SHORTCUTS: readonly KeyShortcut[] = [
  ...shortcutsIn(MOVES),
  ...shortcutsIn(OPEN),
  ...shortcutsIn(GESTURES),
]

/**
 * Reads a key of the table, whatever its case. It reads no key pressed with a modifier, typed in a field, or pressed in
 * a dialog or a panel over the table. It reads a key that a link or a button answers itself, an arrow or Enter, only
 * from the page or from a row's link.
 */
function keyOfTheTable(event: KeyboardEvent, rowLinks: readonly (HTMLElement | null)[]): string | undefined {
  if (event.altKey || event.ctrlKey || event.metaKey || isTyping(event.target) || inADialog(event.target))
    return undefined
  const key = keyNamed(event.key)
  if (!MOVES[key] && !OPEN[key] && !GESTURES[key]) return undefined
  return isALetter(key) || isThePageOrOneOf(event.target, rowLinks) ? key : undefined
}

const isALetter = (key: string) => key.length === 1

const isThePageOrOneOf = (target: EventTarget | null, rowLinks: readonly (HTMLElement | null)[]) =>
  target === document.body || rowLinks.some((link) => link === target)

type Props = { organizations: OrganizationInList[]; onGesture: OnGesture }

/** The organizations found, one dense row each: what the search's answer holds, nothing more. */
export function OrganizationsTable({ organizations, onGesture }: Props) {
  const { t } = useTranslation()
  useShortcutsShown(ORGANIZATIONS_TABLE_SHORTCUTS)
  const [activated, setActivated] = useState(0)
  const active = Math.min(activated, organizations.length - 1)
  const links = useRef<(HTMLAnchorElement | null)[]>([])
  /** Activates the row the pointer moves over, and gives it the focus, unless the member types in a field. */
  const pointAt = (index: number) => {
    setActivated(index)
    if (!isTyping(document.activeElement)) links.current[index]?.focus({ preventScroll: true })
  }
  /** Acts on the active row. The focus activates the row it enters. */
  useKeysReadBy(
    (event) => keyOfTheTable(event, links.current),
    (key) => {
      const move = MOVES[key]
      const gesture = GESTURES[key]
      const organization = organizations[active]
      if (move) links.current[active + move.step]?.focus()
      else if (OPEN[key]) links.current[active]?.click()
      else if (gesture && organization) onGesture(gesture.gesture, organization)
    },
  )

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
            <span className="sr-only">{t('organizations.table.gestures.title')}</span>
          </th>
        </tr>
      </thead>
      <tbody className="block md:table-row-group">
        {organizations.map((organization, index) => (
          <OrganizationRow
            key={organization.id}
            organization={organization}
            linkRef={(link) => {
              links.current[index] = link
            }}
            active={index === active}
            onActivate={() => setActivated(index)}
            onPointerEnter={() => pointAt(index)}
            onGesture={(gesture) => onGesture(gesture, organization)}
          />
        ))}
      </tbody>
    </table>
  )
}

type RowProps = {
  organization: OrganizationInList
  linkRef: Ref<HTMLAnchorElement>
  /** The row the keys act on, which offers the gestures. */
  active: boolean
  onActivate: () => void
  onPointerEnter: () => void
  onGesture: (gesture: RowGesture) => void
}

function OrganizationRow({ organization, linkRef, active, onActivate, onPointerEnter, onGesture }: RowProps) {
  return (
    <tr
      data-active={active || undefined}
      className="relative flex flex-wrap items-center gap-x-3 gap-y-1 border-b px-4 py-2.5 transition-colors duration-120 last:border-b-0 data-active:bg-accent/60 md:table-row md:h-11 md:p-0"
      onFocus={onActivate}
      onPointerEnter={onPointerEnter}
    >
      <td className="w-full min-w-0 md:w-2/5 md:max-w-0 md:px-4 md:py-1.5">
        <span className="flex min-w-0 items-center gap-3">
          <OrganizationAvatar
            name={organization.name}
            logoUrl={organization.logo?.smallUrl}
            className="size-7 rounded-chip"
          />
          <Link
            ref={linkRef}
            tabIndex={active ? 0 : -1}
            to="/organizations/$organizationId"
            params={{ organizationId: organization.id }}
            className="min-w-0 truncate font-semibold after:absolute after:inset-0 focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-ring focus-visible:after:ring-inset"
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
      <td className="relative w-full pl-10 max-md:empty:hidden md:w-auto md:whitespace-nowrap md:px-4 md:py-1.5">
        {active && <RowGestures onGesture={onGesture} />}
      </td>
    </tr>
  )
}

/** Each gesture's label and key. */
const BUTTONS = [
  { gesture: 'note', label: 'organizations.table.gestures.note', key: 'L' },
  { gesture: 'plan', label: 'organizations.table.gestures.plan', key: 'P' },
  { gesture: 'toDo', label: 'organizations.table.gestures.toDo', key: 'A' },
] as const

function RowGestures({ onGesture }: { onGesture: (gesture: RowGesture) => void }) {
  const { t } = useTranslation()

  return (
    <span className="flex justify-end gap-1.5">
      {BUTTONS.map(({ gesture, label, key }) => (
        <Button
          key={gesture}
          size="sm"
          variant="outline"
          aria-keyshortcuts={key}
          onClick={() => onGesture(gesture)}
        >
          {t(label)} <Kbd>{key}</Kbd>
        </Button>
      ))}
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
    <Badge variant="outline" className="relative max-w-full whitespace-normal border-warning bg-warning/15">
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
