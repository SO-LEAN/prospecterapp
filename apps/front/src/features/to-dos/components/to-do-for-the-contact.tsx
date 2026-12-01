import { useTranslation } from 'react-i18next'
import { Dialog } from '@/shared/ui/dialog'
import { useNoteToDo } from '../mutations'
import { AddToDoContent, AddToDoForm } from './to-dos-section'

type Contact = { id: string; name: string }

type Props = {
  /** The contact the to-do is for, or none while the dialog is closed. */
  contact: Contact | null
  onClose: () => void
  /** Where the focus goes once the dialog closes, when nothing triggered it. */
  onCloseAutoFocus?: (event: Event) => void
}

/** A to-do noted for a contact away from their card: the dialog names them, since no card does. */
export function ToDoForTheContact({ contact, onClose, onCloseAutoFocus }: Props) {
  const { t } = useTranslation()
  const note = useNoteToDo()

  return (
    <Dialog open={contact !== null} onOpenChange={(open) => !open && onClose()}>
      <AddToDoContent onCloseAutoFocus={onCloseAutoFocus}>
        {contact && (
          <>
            <p className="text-sm font-medium">{t('toDos.forName', { name: contact.name })}</p>
            <AddToDoForm
              onNote={(body) => note.mutateAsync({ params: { path: { id: contact.id } }, body })}
              onDone={onClose}
            />
          </>
        )}
      </AddToDoContent>
    </Dialog>
  )
}
