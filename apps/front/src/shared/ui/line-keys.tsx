import { createContext, type ReactElement, type ReactNode, useContext } from 'react'
import { KeyTooltip } from './key-tooltip'

/** Whether the enclosing line's buttons answer their keys now, or null outside a list whose lines answer keys. */
const LineKeysContext = createContext<boolean | null>(null)

/**
 * A line of a list whose lines answer keys. Only the active line of the active card answers them: its buttons name
 * their keys and show them in their tooltips (`KeyOfTheLine`).
 */
export function LineWithKeys({ answering, children }: { answering: boolean; children: ReactNode }) {
  return <LineKeysContext value={answering}>{children}</LineKeysContext>
}

type Props = {
  /** The key the button answers, as the help lists it. */
  shortcut: string
  /** What the button does, as it says it: « Fait ». */
  label: string
  /** The button. */
  children: ReactElement
}

/**
 * A button of a line whose list answers keys. On the line that answers them now, the button names its key and shows it
 * in its tooltip (`KeyTooltip`). On the other lines, it names nothing, because the key does nothing there. Outside such
 * a list, it is the button alone.
 */
export function KeyOfTheLine({ shortcut, label, children }: Props) {
  const answering = useContext(LineKeysContext)
  if (answering === null) return children

  return (
    <KeyTooltip shortcut={shortcut} label={label} acts={answering}>
      {children}
    </KeyTooltip>
  )
}
