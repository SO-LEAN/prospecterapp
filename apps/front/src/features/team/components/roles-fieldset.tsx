import { type Control, Controller, type FieldValues, type Path } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Checkbox } from '@/shared/ui/checkbox'
import { Label } from '@/shared/ui/label'
import { TEAM_ROLES, type TeamRole } from '../schema'

type Props<Values extends FieldValues> = {
  control: Control<Values>
  /** The form's field that holds the roles chosen. */
  name: Path<Values>
}

/** The roles a member works with, one checkbox each, in the API's order, with the refusal of the whole group. */
export function RolesFieldset<Values extends FieldValues>({ control, name }: Props<Values>) {
  const { t } = useTranslation()

  return (
    <Controller
      control={control}
      name={name}
      render={({ field, fieldState }) => {
        const chosen: readonly TeamRole[] = field.value
        return (
          <fieldset className="space-y-2" aria-invalid={fieldState.error ? true : undefined}>
            <legend className="font-medium text-sm">{t('settings.team.invitation.roles')}</legend>
            {TEAM_ROLES.map((role) => (
              <div key={role} className="flex items-center gap-2">
                <Checkbox
                  id={`role-${role}`}
                  checked={chosen.includes(role)}
                  onCheckedChange={(checked) =>
                    field.onChange(
                      TEAM_ROLES.filter((one) => (one === role ? checked === true : chosen.includes(one))),
                    )
                  }
                />
                <Label htmlFor={`role-${role}`}>{t(`settings.team.roles.${role}`)}</Label>
              </div>
            ))}
            {fieldState.error && <p className="text-destructive text-xs">{fieldState.error.message}</p>}
          </fieldset>
        )
      }}
    />
  )
}
