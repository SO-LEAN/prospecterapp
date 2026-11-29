import { useState } from 'react'
import type { Chosen } from '@/features/exchanges/components/with-the-chosen'
import {
  inADialog,
  isTyping,
  type KeyShortcut,
  useKeysReadBy,
  useShortcutsShown,
} from '@/shared/hooks/use-shortcuts'
import { GestureOnTheResult, type Started, useGesturesOffered } from './gesture-on-the-result'

type CardGesture = 'note' | 'plan'

/** The gesture each key of a card starts. */
const GESTURES: Record<string, CardGesture> = { L: 'note', P: 'plan' }

/** The keys of a card, as the help lists them. */
export const CARD_SHORTCUTS: readonly KeyShortcut[] = Object.entries(GESTURES).map(([key, does]) => ({
  keys: [key],
  does,
}))

/**
 * Reads the key of a card's gesture, whatever its case. It reads no key while the member types or holds a modifier,
 * or in a dialog or a panel open over the card.
 */
function gestureOf(event: KeyboardEvent): CardGesture | undefined {
  if (event.altKey || event.ctrlKey || event.metaKey || isTyping(event.target) || inADialog(event.target))
    return undefined
  return GESTURES[event.key.toUpperCase()]
}

/**
 * On an organization's or a contact's card, L notes an exchange with it and P plans one, in the dialog the palette
 * opens. A key does nothing when the card's timeline does not offer its gesture.
 */
export function CardShortcuts({ chosen }: { chosen: Chosen }) {
  const offered = useGesturesOffered(chosen)
  const [started, setStarted] = useState<Started | null>(null)
  useKeysReadBy(gestureOf, (gesture) => {
    if (offered[gesture]) setStarted({ gesture, chosen })
  })
  useShortcutsShown(CARD_SHORTCUTS)

  return <GestureOnTheResult started={started} onClose={() => setStarted(null)} />
}
