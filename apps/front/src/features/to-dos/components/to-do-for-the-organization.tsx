import { useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { Dialog } from '@/shared/ui/dialog'
import { organizationToDosQuery } from '../queries'
import type { Recipients } from './to-do-form'
import { AddToDoContent, AddToDoForm, useNoteForTheOrganization } from './to-dos-section'

type Organization = { id: string; name: string }

type Props = {
  /** The organization a list's row holds, or none while the dialog is closed. */
  organization: Organization | null
  recipients?: Recipients
  onClose: () => void
  /** Where the focus goes once the dialog closes. Without a trigger, the dialog would leave it nowhere. */
  onCloseAutoFocus?: (event: Event) => void
}

/** A to-do noted from a list's row, for the row's organization or for one of its contacts. */
export function ToDoForTheOrganization({ organization, recipients, onClose, onCloseAutoFocus }: Props) {
  return (
    <Dialog open={organization !== null} onOpenChange={(open) => !open && onClose()}>
      <AddToDoContent onCloseAutoFocus={onCloseAutoFocus}>
        {organization && <NoteFor organization={organization} recipients={recipients} onClose={onClose} />}
      </AddToDoContent>
    </Dialog>
  )
}

/** The form, once the organization's to-dos are read and offer to note one. Otherwise it says that the member may not. */
function NoteFor({ organization, recipients, onClose }: Props & { organization: Organization }) {
  const { t } = useTranslation()
  const list = useQuery(organizationToDosQuery(organization.id))
  const note = useNoteForTheOrganization(list.data, recipients)

  if (list.isPending) return null
  if (!list.data?._links.noteToDo)
    return (
      <div className="space-y-3">
        <Alert>
          <AlertDescription>{t('toDos.mayNotNote', { name: organization.name })}</AlertDescription>
        </Alert>
        <Button variant="ghost" onClick={onClose}>
          {t('common.back')}
        </Button>
      </div>
    )

  return <AddToDoForm onNote={note} recipients={recipients} onDone={onClose} />
}
