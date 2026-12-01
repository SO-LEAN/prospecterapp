import { useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { Dialog } from '@/shared/ui/dialog'
import { useNoteToDo } from '../mutations'
import { contactToDosQuery } from '../queries'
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

  return (
    <Dialog open={contact !== null} onOpenChange={(open) => !open && onClose()}>
      <AddToDoContent onCloseAutoFocus={onCloseAutoFocus}>
        {contact && (
          <>
            <p className="text-sm font-medium">{t('toDos.forName', { name: contact.name })}</p>
            <NoteFor contact={contact} onClose={onClose} />
          </>
        )}
      </AddToDoContent>
    </Dialog>
  )
}

/** The form, once the contact's to-dos are read and offer to note one. Otherwise it says that the member may not. */
function NoteFor({ contact, onClose }: { contact: Contact; onClose: () => void }) {
  const { t } = useTranslation()
  const note = useNoteToDo()
  const list = useQuery(contactToDosQuery(contact.id))

  if (list.isPending) return null
  if (!list.data?._links.noteToDo)
    return (
      <div className="space-y-3">
        <Alert>
          <AlertDescription>{t('toDos.mayNotNote', { name: contact.name })}</AlertDescription>
        </Alert>
        <Button variant="ghost" onClick={onClose}>
          {t('common.back')}
        </Button>
      </div>
    )

  return (
    <AddToDoForm
      onNote={(body) => note.mutateAsync({ params: { path: { id: contact.id } }, body })}
      onDone={onClose}
    />
  )
}
