import { type ReactElement, useState } from 'react'
import { useKeyShown } from '@/shared/hooks/use-shortcuts'
import { Kbd } from './kbd'
import { THE_BUTTON_SLOT, Tooltip, TooltipContent, TooltipTrigger } from './tooltip'

type Props = {
  shortcut: string
  /** « Fait ». */
  label: string
  acts: boolean
  children: ReactElement
}

/** The tooltip always wraps the button, so that the button stays the same element when its key starts acting. */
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
