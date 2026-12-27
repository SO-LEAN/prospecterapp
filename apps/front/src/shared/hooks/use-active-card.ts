import { createContext, useContext, useEffect } from 'react'
import { create } from 'zustand'

/** Its identity is the object itself. */
export type KeysCard = { opensActive: boolean }

/** `reading` holds a card once for each component that reads keys in it. */
const useCards = create<{ reading: readonly KeysCard[]; chosen: KeysCard | null }>(() => ({
  reading: [],
  chosen: null,
}))

export const KeysCardContext = createContext<KeysCard | null>(null)

/** The card the member chose last, while it still reads keys. Otherwise the one that opens active, otherwise the first. */
function activeOf(reading: readonly KeysCard[], chosen: KeysCard | null): KeysCard | undefined {
  if (chosen && reading.includes(chosen)) return chosen
  return reading.find(({ opensActive }) => opensActive) ?? reading[0]
}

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

/** A component outside a card always reads its keys. Inside a card, it reads them only in the active card. */
export function mayReadKeysIn(card: KeysCard | null): boolean {
  if (!card) return true
  const { reading, chosen } = useCards.getState()
  return activeOf(reading, chosen) === card
}

export function useActiveCard(card: KeysCard | null) {
  const reading = useCards((state) => state.reading)
  const chosen = useCards((state) => state.chosen)

  return { isActive: activeOf(reading, chosen) === card, amongOthers: new Set(reading).size > 1 }
}

/** A card that reads no key leaves the active card as it is. */
export function choose(card: KeysCard) {
  useCards.setState((state) => (state.reading.includes(card) ? { chosen: card } : state))
}
