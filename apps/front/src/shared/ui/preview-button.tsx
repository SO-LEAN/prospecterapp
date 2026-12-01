import { PanelRightOpen } from 'lucide-react'
import type { FocusEvent } from 'react'
import { PREVIEW_KEYS, type Previewing } from '@/shared/hooks/use-previewed-rows'
import { Button } from '@/shared/ui/button'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/shared/ui/tooltip'

/**
 * The preview button's tooltip shows on hover only. The keys move the focus from row to row, where a tooltip would
 * cover the next rows and take Escape from the preview. Its name already says what it does to a screen reader.
 */
const keepTheTooltipClosed = (event: FocusEvent) => event.preventDefault()

/**
 * The tooltip's trigger would give its own slot to the button. The button keeps its slot, which the phone's rule reads
 * to make it a touch target (`app/styles.css`).
 */
const THE_BUTTON_SLOT = { 'data-slot': 'button' }

type Props = {
  previewing: Previewing
  /** What the button does for its row, for a screen reader: « Aperçu de Safran SA ». */
  label: string
  /** What its tooltip says: « Aperçu ». */
  tooltip: string
  /** Whether the button is in the tab order: a table may keep only its active row's controls there. */
  tabIndex?: number
}

/** A row's preview button, which holds the row's focus, answers its keys, and stays pressed while its row is previewed. */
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
