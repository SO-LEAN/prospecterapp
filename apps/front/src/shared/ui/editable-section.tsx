import { Pencil } from 'lucide-react'
import { createContext, type ReactNode, use, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/shared/ui/dialog'

type Props = {
  title: string
  children: ReactNode
  editable: boolean
  editor: (close: () => void) => ReactNode
  /** The anchor a link lands on. The browser then scrolls the section into view. */
  id?: string
  /** The editor opens in a dialog with this heading, for a form too wide for the section's column. */
  editInADialog?: Heading
  className?: string
}

type Heading = { title: string; description: string }

/** How the member opened the editor: from an invitation that names its field, or from the section's edit button. */
type Opening = { field?: string }

const StartEditing = createContext<((field?: string) => void) | null>(null)

const OpenedEditor = createContext<Opening | null>(null)

/** Opens the enclosing section's editor on a field, or is null when that section offers no editing. */
export const useStartEditing = () => use(StartEditing)

/** How the enclosing section's editor was opened, or null outside an editable section. */
export const useOpening = () => use(OpenedEditor)

/**
 * A card that shows one part of a resource. When `editable`, its own small form changes that part in place.
 * `editable` means the API offers the action: its link is there.
 */
export function EditableSection({ title, children, editable, editor, id, editInADialog, className }: Props) {
  const { t } = useTranslation()
  const [opening, setOpening] = useState<Opening | null>(null)
  const editing = opening !== null
  const close = () => setOpening(null)
  const editsInPlace = editing && editable && !editInADialog

  return (
    <Card id={id} className={cn('scroll-mt-20', className)}>
      <CardHeader>
        <CardTitle>{title}</CardTitle>
        {editable && !editsInPlace && (
          <CardAction>
            <Button
              variant="ghost"
              size="sm"
              onClick={() => setOpening({})}
              aria-label={t('common.editSection', { section: title })}
            >
              <Pencil /> {t('common.edit')}
            </Button>
          </CardAction>
        )}
      </CardHeader>
      <CardContent className="text-sm">
        {editsInPlace ? (
          <OpenedEditor value={opening}>{editor(close)}</OpenedEditor>
        ) : (
          <StartEditing value={editable ? (field) => setOpening({ field }) : null}>{children}</StartEditing>
        )}
      </CardContent>
      {editInADialog && editable && (
        <Dialog open={editing} onOpenChange={(open) => !open && close()}>
          <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-2xl">
            <DialogHeader>
              <DialogTitle>{editInADialog.title}</DialogTitle>
              <DialogDescription>{editInADialog.description}</DialogDescription>
            </DialogHeader>
            {opening && <OpenedEditor value={opening}>{editor(close)}</OpenedEditor>}
          </DialogContent>
        </Dialog>
      )}
    </Card>
  )
}
