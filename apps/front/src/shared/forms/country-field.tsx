import { Controller, type FieldValues } from 'react-hook-form'
import { CountrySelect } from '@/shared/ui/form/country-select'
import { FormField, type FormFieldProps } from './form-field'

/** The field gives its label and its error to its direct child, so the `Controller` wraps the field. */
export function CountryField<Values extends FieldValues>({
  form,
  name,
  ...field
}: Omit<FormFieldProps<Values>, 'children'>) {
  return (
    <Controller
      control={form.control}
      name={name}
      render={({ field: { value, onChange, ref } }) => (
        <FormField form={form} name={name} {...field}>
          <CountrySelect ref={ref} value={value} onChange={onChange} />
        </FormField>
      )}
    />
  )
}
