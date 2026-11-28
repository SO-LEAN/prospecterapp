import { Dialog } from '@/shared/ui/dialog'
import { useNoteToDo } from '../mutations'
import { AddToDoContent, AddToDoForm } from './to-dos-section'

type Props = {
  /** The contact the to-do is for, or none while the dialog is closed. */
  contactId: string | null
  onClose: () => void
}

/** A to-do noted for a contact away from their card. */
export function ToDoForTheContact({ contactId, onClose }: Props) {
  const note = useNoteToDo()

  return (
    <Dialog open={contactId !== null} onOpenChange={(open) => !open && onClose()}>
      <AddToDoContent>
        {contactId && (
          <AddToDoForm
            onNote={(body) => note.mutateAsync({ params: { path: { id: contactId } }, body })}
            onDone={onClose}
          />
        )}
      </AddToDoContent>
    </Dialog>
  )
}
