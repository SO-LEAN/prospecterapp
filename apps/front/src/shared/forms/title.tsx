import type { Ref } from 'react'
import { Controller, type FieldValues } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/shared/ui/select'
import { FormField, type FormFieldProps } from './form-field'

/** Unknown (x) comes first: the choice for a contact whose title is not recorded. */
export const TITLES = ['x', 'ms', 'mr'] as const

export type Title = (typeof TITLES)[number]

export const UNKNOWN_TITLE: Title = 'x'

export const titleSchema = z.enum(TITLES)

type SelectProps = {
  ref?: Ref<HTMLButtonElement>
  id?: string
  value: Title
  onChange: (title: Title) => void
  'aria-invalid'?: boolean
  'aria-describedby'?: string
}

function TitleSelect({ ref, value, onChange, ...trigger }: SelectProps) {
  const { t } = useTranslation()

  return (
    <Select value={value} onValueChange={(next) => onChange(titleSchema.parse(next))}>
      <SelectTrigger ref={ref} className="w-full" {...trigger}>
        <SelectValue />
      </SelectTrigger>
      <SelectContent>
        {TITLES.map((title) => (
          <SelectItem key={title} value={title}>
            {t(`titles.${title}`)}
          </SelectItem>
        ))}
      </SelectContent>
    </Select>
  )
}

/**
 * A contact's title, in a `FormField`, never required. The `Controller` wraps the field. The field gives its label
 * and its error to its direct child, the list itself.
 */
export function TitleField<Values extends FieldValues>({
  form,
  name,
  ...field
}: Omit<FormFieldProps<Values>, 'children' | 'label'>) {
  const { t } = useTranslation()

  return (
    <Controller
      control={form.control}
      name={name}
      render={({ field: { value, onChange, ref } }) => (
        <FormField
          form={form}
          name={name}
          label={t('fields.title')}
          optional={t('common.optional')}
          {...field}
        >
          <TitleSelect ref={ref} value={value} onChange={onChange} />
        </FormField>
      )}
    />
  )
}
