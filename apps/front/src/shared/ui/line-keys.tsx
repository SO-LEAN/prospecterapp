import { createContext, type ReactElement, type ReactNode, useContext, useState } from 'react'
import { useKeyShown } from '@/shared/hooks/use-shortcuts'
import { Kbd } from './kbd'
import { THE_BUTTON_SLOT, Tooltip, TooltipContent, TooltipTrigger } from './tooltip'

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

type KeyProps = {
  /** The key the button answers, as the help lists it. */
  shortcut: string
  /** What the button does, as it says it: « Fait ». */
  label: string
  /** The button. */
  children: ReactElement
}

/**
 * A button of a line whose list answers keys. On the line that answers them now, the button names its key for a screen
 * reader, and shows it in a tooltip on hover and on focus: « Fait F ». On the other lines, the tooltip stays closed and
 * names nothing, because the key does nothing there. The tooltip wraps the button on every line of the list, so that
 * the button stays the same element, focused or pressed, when its line starts answering keys. Outside such a list, it
 * is the button alone.
 */
export function KeyOfTheLine({ shortcut, label, children }: KeyProps) {
  const answering = useContext(LineKeysContext)
  const shown = useKeyShown()
  const [open, setOpen] = useState(false)
  if (answering === null) return children

  return (
    <Tooltip open={answering && open} onOpenChange={setOpen}>
      <TooltipTrigger asChild {...THE_BUTTON_SLOT} aria-keyshortcuts={answering ? shortcut : undefined}>
        {children}
      </TooltipTrigger>
      <TooltipContent className="flex items-center gap-1.5">
        {label}
        <Kbd>{shown(shortcut)}</Kbd>
      </TooltipContent>
    </Tooltip>
  )
}

/** A button's key: shown on a line that answers keys now, hidden in its place on the other lines, absent elsewhere. */
export function LineKbd({ shortcut }: { shortcut: string }) {
  const answering = useContext(LineKeysContext)
  const shown = useKeyShown()
  if (answering === null) return null
  return <Kbd className={answering ? undefined : 'invisible'}>{shown(shortcut)}</Kbd>
}
