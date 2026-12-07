import { type ReactElement, useState } from 'react'
import { useKeyShown } from '@/shared/hooks/use-shortcuts'
import { Kbd } from './kbd'
import { THE_BUTTON_SLOT, Tooltip, TooltipContent, TooltipTrigger } from './tooltip'

type Props = {
  /** The key the button answers, as the help lists it. */
  shortcut: string
  /** What the button does, as it says it: « Fait ». */
  label: string
  /** Whether the key acts now. */
  acts: boolean
  /** The button. */
  children: ReactElement
}

/**
 * A button whose key acts only at times. While it acts, the button names its key for a screen reader, and shows it in a
 * tooltip on hover and on focus: « Fait F ». Otherwise, the tooltip stays closed and names nothing. The tooltip always
 * wraps the button, so that the button stays the same element, focused or pressed, when its key starts acting.
 */
export function KeyTooltip({ shortcut, label, acts, children }: Props) {
  const shown = useKeyShown()
  const [open, setOpen] = useState(false)

  return (
    <Tooltip open={acts && open} onOpenChange={setOpen}>
      <TooltipTrigger asChild {...THE_BUTTON_SLOT} aria-keyshortcuts={acts ? shortcut : undefined}>
        {children}
      </TooltipTrigger>
      <TooltipContent className="flex items-center gap-1.5">
        {label}
        <Kbd>{shown(shortcut)}</Kbd>
      </TooltipContent>
    </Tooltip>
  )
}
