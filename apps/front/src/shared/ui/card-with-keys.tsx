import type * as React from 'react'
import { useContext, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { choose, type KeysCard, KeysCardContext, useActiveCard } from '@/shared/hooks/use-active-card'
import {
  type KeyShortcut,
  type ShortcutAction,
  useCardShortcuts,
  useKeyShown,
} from '@/shared/hooks/use-shortcuts'
import { fr } from '@/shared/i18n/fr'
import { cn } from '@/shared/lib/utils'
import { Card } from './card'
import { Kbd } from './kbd'

type Props = React.ComponentProps<typeof Card> & {
  /** Whether the card's keys act as the page opens, before the member chooses another card. */
  opensActive?: boolean
}

/**
 * A card whose components read keys. Its keys act only while it is the page's active card. The active card shows
 * outlined when other cards on the page read keys too. A click in it, or the focus moving into it, makes it the
 * active card.
 */
export function CardWithKeys({ opensActive = false, className, ...props }: Props) {
  const [card] = useState<KeysCard>(() => ({ opensActive }))
  const { isActive, amongOthers } = useActiveCard(card)

  return (
    <KeysCardContext value={card}>
      <Card
        data-active={(isActive && amongOthers) || undefined}
        onPointerDownCapture={() => choose(card)}
        onFocusCapture={() => choose(card)}
        className={cn('data-active:ring-1 data-active:ring-ring', className)}
        {...props}
      />
    </KeysCardContext>
  )
}

/**
 * The enclosing card's keys, in its header. Each word shows once, after the keys that do it (« J K naviguer · F
 * fait »). In an inactive card, the list keeps its place, hidden, so that the card does not grow once it becomes active.
 */
export function KeysReminder() {
  const { t } = useTranslation()
  const card = useContext(KeysCardContext)
  const shortcuts = useCardShortcuts()
  const shown = useKeyShown()
  const { isActive } = useActiveCard(card)

  return (
    <ul
      aria-label={t('shortcuts.ofTheCard')}
      aria-hidden={!isActive || undefined}
      className={cn(
        'flex flex-wrap items-center justify-end gap-x-1.5 gap-y-1 text-muted-foreground text-sm',
        !isActive && 'invisible',
      )}
    >
      {groupedBySaying(shortcuts, (does) => t(briefOf(does))).map(({ says, keys }) => (
        <li key={says} className="flex items-center gap-1 [&:not(:first-child)]:before:content-['·']">
          {keys.map((key) => (
            <Kbd key={key} aria-hidden={false}>
              {shown(key)}
            </Kbd>
          ))}
          {says}
        </li>
      ))}
    </ul>
  )
}

/**
 * The word a shortcut's action takes in a key list: its brief word, or else the help's sentence. i18next's typed keys
 * refuse a list of fallback keys built from the action, so the word is looked up here.
 */
const briefOf = (does: ShortcutAction) =>
  Object.hasOwn(fr.shortcuts.brief, does)
    ? (`shortcuts.brief.${does as keyof (typeof fr)['shortcuts']['brief']}` as const)
    : (`shortcuts.does.${does}` as const)

/** The keys that say the same word, together, in the order of the first one. */
function groupedBySaying(shortcuts: readonly KeyShortcut[], sayingOf: (does: ShortcutAction) => string) {
  const groups = new Map<string, string[]>()
  for (const { keys, does } of shortcuts) {
    const says = sayingOf(does)
    groups.set(says, [...(groups.get(says) ?? []), ...keys])
  }
  return [...groups].map(([says, keys]) => ({ says, keys }))
}
