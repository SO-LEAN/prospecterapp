import { createContext, type ReactElement, type ReactNode, useContext } from 'react'
import { KeyTooltip } from './key-tooltip'

/** Null outside a list whose lines answer keys. */
const LineKeysContext = createContext<boolean | null>(null)

/** Only the active line of the active card answers keys. */
export function LineWithKeys({ answering, children }: { answering: boolean; children: ReactNode }) {
  return <LineKeysContext value={answering}>{children}</LineKeysContext>
}

type Props = {
  shortcut: string
  /** « Fait ». */
  label: string
  children: ReactElement
}

/** On the other lines, the button names nothing, because the key does nothing there. */
export function KeyOfTheLine({ shortcut, label, children }: Props) {
  const answering = useContext(LineKeysContext)
  if (answering === null) return children

  return (
    <KeyTooltip shortcut={shortcut} label={label} acts={answering}>
      {children}
    </KeyTooltip>
  )
}
