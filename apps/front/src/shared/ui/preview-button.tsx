import { PanelRightOpen } from 'lucide-react'
import type { FocusEvent } from 'react'
import { PREVIEW_KEYS, type Previewing } from '@/shared/hooks/use-previewed-rows'
import { Button } from '@/shared/ui/button'
import { THE_BUTTON_SLOT, Tooltip, TooltipContent, TooltipTrigger } from '@/shared/ui/tooltip'

/**
 * The keys move the focus from row to row, where a tooltip would cover the next rows and take Escape from the
 * preview. Its name already says what it does to a screen reader.
 */
const keepTheTooltipClosed = (event: FocusEvent) => event.preventDefault()

type Props = {
  previewing: Previewing
  /** « Aperçu de Safran SA ». */
  label: string
  /** « Aperçu ». */
  tooltip: string
  /** A table may keep only its active row's controls in the tab order. */
  tabIndex?: number
}

export function PreviewButton({ previewing, label, tooltip, tabIndex }: Props) {
  return (
    <Tooltip>
      <TooltipTrigger asChild {...THE_BUTTON_SLOT} onFocus={keepTheTooltipClosed}>
        <Button
          ref={previewing.buttonRef}
          variant="ghost"
          size="icon-sm"
          tabIndex={tabIndex}
          aria-pressed={previewing.previewed}
          aria-keyshortcuts={PREVIEW_KEYS}
          aria-label={label}
          onClick={previewing.onPreview}
        >
          <PanelRightOpen aria-hidden />
        </Button>
      </TooltipTrigger>
      <TooltipContent side="left">{tooltip}</TooltipContent>
    </Tooltip>
  )
}
