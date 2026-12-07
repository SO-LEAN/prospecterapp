import { createContext, type ReactNode, useContext } from 'react'
import { useKeyShown } from '@/shared/hooks/use-shortcuts'
import { Kbd } from './kbd'

/** Whether the enclosing line's buttons answer their keys now, or null outside a list whose lines answer keys. */
const LineKeysContext = createContext<boolean | null>(null)

/**
 * A line of a list whose lines answer keys. Only the active line of the active card answers them: its buttons show
 * their keys. The other lines keep the keys' place, hidden, so that their buttons do not move once they become active.
 */
export function LineWithKeys({ answering, children }: { answering: boolean; children: ReactNode }) {
  return <LineKeysContext value={answering}>{children}</LineKeysContext>
}

/** Gives the key a button answers, for its `aria-keyshortcuts`: only on a line that answers its keys now. */
export function useKeysOfTheLine(): (key: string) => string | undefined {
  const answering = useContext(LineKeysContext)
  return (key) => (answering ? key : undefined)
}

/** A button's key: shown on a line that answers keys now, hidden in its place on the other lines, absent elsewhere. */
export function LineKbd({ shortcut }: { shortcut: string }) {
  const answering = useContext(LineKeysContext)
  const shown = useKeyShown()
  if (answering === null) return null
  return <Kbd className={answering ? undefined : 'invisible'}>{shown(shortcut)}</Kbd>
}
