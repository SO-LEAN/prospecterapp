import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { SectionForm } from '@/shared/forms/section-form'
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/shared/ui/dialog'
import { useChangeRoles } from '../mutations'
import { type RolesValues, rolesSchema, type TeamRole } from '../schema'
import { RolesFieldset } from './roles-fieldset'

type Props = {
  /** The member's link that changes their roles. */
  link: Link
  /** The member's name, as their row shows it. */
  name: string
  /** The roles they work with now. */
  roles: TeamRole[]
  open: boolean
  onClose: () => void
}

/** Changes the roles a member works with, starting from those they have. */
export function RolesDialog({ link, name, roles, open, onClose }: Props) {
  const { t } = useTranslation()
  const change = useChangeRoles()

  return (
    <Dialog open={open} onOpenChange={(opened) => !opened && onClose()}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('settings.team.rolesOf', { name })}</DialogTitle>
        </DialogHeader>
        <SectionForm<RolesValues>
          schema={rolesSchema}
          defaultValues={{ roles }}
          fields={['roles']}
          columns={1}
          save={(values) => change.mutateAsync({ link, body: values })}
          onDone={onClose}
        >
          {(form) => <RolesFieldset control={form.control} name="roles" />}
        </SectionForm>
      </DialogContent>
    </Dialog>
  )
}
