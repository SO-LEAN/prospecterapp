import { createContext, useContext, useEffect } from 'react'
import { create } from 'zustand'

/** A card whose components read keys. Its identity is the object itself. */
export type KeysCard = { opensActive: boolean }

/**
 * The cards that read keys on the page, once per component that reads them in the card, and the card the member
 * chose last.
 */
const useCards = create<{ reading: readonly KeysCard[]; chosen: KeysCard | null }>(() => ({
  reading: [],
  chosen: null,
}))

/** The card that encloses a component, or null outside every card with keys. */
export const KeysCardContext = createContext<KeysCard | null>(null)

/**
 * The card whose keys act: the one the member chose last, while it still reads keys. Otherwise the one that opens
 * active, otherwise the first one that reads keys.
 */
function activeOf(reading: readonly KeysCard[], chosen: KeysCard | null): KeysCard | undefined {
  if (chosen && reading.includes(chosen)) return chosen
  return reading.find(({ opensActive }) => opensActive) ?? reading[0]
}

/** Counts the enclosing card among the cards that read keys while the component is mounted. */
export function useCountAsReadingKeys() {
  const card = useContext(KeysCardContext)
  useEffect(() => {
    if (!card) return
    useCards.setState(({ reading }) => ({ reading: [...reading, card] }))
    return () =>
      useCards.setState(({ reading }) => {
        const index = reading.indexOf(card)
        return { reading: reading.filter((_, other) => other !== index) }
      })
  }, [card])
}

/** Whether a component in this card may read its keys now: always outside a card, only in the active card inside. */
export function mayReadKeysIn(card: KeysCard | null): boolean {
  if (!card) return true
  const { reading, chosen } = useCards.getState()
  return activeOf(reading, chosen) === card
}

/** Whether the card is the one whose keys act now, and whether other cards on the page read keys too. */
export function useActiveCard(card: KeysCard | null) {
  const reading = useCards((state) => state.reading)
  const chosen = useCards((state) => state.chosen)

  return { isActive: activeOf(reading, chosen) === card, amongOthers: new Set(reading).size > 1 }
}

/**
 * Makes the card the one whose keys act, as the member clicks in it or moves the focus into it. A card that reads no
 * key leaves the active card as it is.
 */
export function choose(card: KeysCard) {
  useCards.setState((state) => (state.reading.includes(card) ? { chosen: card } : state))
}
