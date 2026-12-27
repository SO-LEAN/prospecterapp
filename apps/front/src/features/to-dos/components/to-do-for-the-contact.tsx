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
  /** None while the dialog is closed. */
  contact: Contact | null
  onClose: () => void
  onCloseAutoFocus?: (event: Event) => void
}

/** The dialog names the contact, since no card does. */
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
      onNote={(body) => note.mutateAsync({ link: list.data._links.noteToDo, body })}
      onDone={onClose}
    />
  )
}
