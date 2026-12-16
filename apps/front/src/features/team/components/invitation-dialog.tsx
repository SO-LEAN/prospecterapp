import { Controller } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { FormField } from '@/shared/forms/form-field'
import { SectionForm } from '@/shared/forms/section-form'
import { Checkbox } from '@/shared/ui/checkbox'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/shared/ui/dialog'
import { Input } from '@/shared/ui/input'
import { Label } from '@/shared/ui/label'
import { useRegisterMember } from '../mutations'
import { type InvitationValues, invitationSchema, TEAM_ROLES } from '../schema'

type Props = {
  /** The team's link that invites a member. */
  link: Link
  open: boolean
  onClose: () => void
}

/**
 * Invites a member into my account: the email they will sign in with, and the roles they work with. Prospector comes
 * checked, as most members prospect.
 */
export function InvitationDialog({ link, open, onClose }: Props) {
  const { t } = useTranslation()
  const register = useRegisterMember()

  return (
    <Dialog open={open} onOpenChange={(opened) => !opened && onClose()}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('settings.team.invite')}</DialogTitle>
          <DialogDescription>{t('settings.team.invitation.description')}</DialogDescription>
        </DialogHeader>
        <SectionForm<InvitationValues>
          schema={invitationSchema}
          defaultValues={{ email: '', roles: ['prospector'] }}
          fields={['email', 'roles']}
          columns={1}
          submitLabel={t('settings.team.invitation.send')}
          save={(values) => register.mutateAsync({ link, body: values })}
          onDone={onClose}
        >
          {(form) => (
            <>
              <FormField form={form} name="email" label={t('fields.loginEmail')}>
                <Input type="email" autoComplete="off" {...form.register('email')} />
              </FormField>
              <Controller
                control={form.control}
                name="roles"
                render={({ field, fieldState }) => (
                  <fieldset className="space-y-2" aria-invalid={fieldState.error ? true : undefined}>
                    <legend className="font-medium text-sm">{t('settings.team.invitation.roles')}</legend>
                    {TEAM_ROLES.map((role) => (
                      <div key={role} className="flex items-center gap-2">
                        <Checkbox
                          id={`role-${role}`}
                          checked={field.value.includes(role)}
                          onCheckedChange={(checked) =>
                            field.onChange(
                              TEAM_ROLES.filter((one) =>
                                one === role ? checked === true : field.value.includes(one),
                              ),
                            )
                          }
                        />
                        <Label htmlFor={`role-${role}`}>{t(`settings.team.roles.${role}`)}</Label>
                      </div>
                    ))}
                    {fieldState.error && (
                      <p className="text-destructive text-xs">{fieldState.error.message}</p>
                    )}
                  </fieldset>
                )}
              />
            </>
          )}
        </SectionForm>
      </DialogContent>
    </Dialog>
  )
}
