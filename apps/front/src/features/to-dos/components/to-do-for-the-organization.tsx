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
  /** None while the dialog is closed. */
  organization: Organization | null
  recipients?: Recipients
  onClose: () => void
  /** Without a trigger, the dialog would leave the focus nowhere. */
  onCloseAutoFocus?: (event: Event) => void
}

export function ToDoForTheOrganization({ organization, recipients, onClose, onCloseAutoFocus }: Props) {
  return (
    <Dialog open={organization !== null} onOpenChange={(open) => !open && onClose()}>
      <AddToDoContent onCloseAutoFocus={onCloseAutoFocus}>
        {organization && <NoteFor organization={organization} recipients={recipients} onClose={onClose} />}
      </AddToDoContent>
    </Dialog>
  )
}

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
