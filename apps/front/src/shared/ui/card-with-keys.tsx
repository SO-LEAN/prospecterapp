import type * as React from 'react'
import { useContext, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { choose, type KeysCard, KeysCardContext, useActiveCard } from '@/shared/hooks/use-active-card'
import { type ShortcutAction, useCardShortcuts, useKeyShown } from '@/shared/hooks/use-shortcuts'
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

/** What the keys a card's header recalls do: move from line to line. */
const MOVING: readonly ShortcutAction[] = ['nextLine', 'previousLine']

/** The fewest lines a card needs for its keys to move from one to another. */
const ENOUGH_LINES_TO_MOVE = 2

/**
 * The enclosing card's keys that move from line to line, in its header (« J K naviguer »). The member learns the other
 * keys on the buttons that answer them. In an inactive card, or in a card of fewer than two lines, the list keeps its
 * place, hidden, so that the card does not grow once it becomes active or a line arrives.
 */
export function KeysReminder({ lines }: { lines: number }) {
  const { t } = useTranslation()
  const card = useContext(KeysCardContext)
  const moving = useCardShortcuts().filter(({ does }) => MOVING.includes(does))
  const shown = useKeyShown()
  const { isActive } = useActiveCard(card)
  const recalls = isActive && lines >= ENOUGH_LINES_TO_MOVE

  return (
    <ul
      aria-label={t('shortcuts.ofTheCard')}
      aria-hidden={!recalls || undefined}
      className={cn(
        'flex flex-wrap items-center justify-end gap-x-1.5 gap-y-1 text-muted-foreground text-sm',
        !recalls && 'invisible',
      )}
    >
      {moving.length > 0 && (
        <li className="flex items-center gap-1">
          {moving
            .flatMap(({ keys }) => keys)
            .map((key) => (
              <Kbd key={key} aria-hidden={false}>
                {shown(key)}
              </Kbd>
            ))}
          {t('shortcuts.navigate')}
        </li>
      )}
    </ul>
  )
}
