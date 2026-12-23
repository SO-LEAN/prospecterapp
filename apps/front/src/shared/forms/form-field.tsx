import type { ComponentProps } from 'react'
import { type FieldValues, get, type Path, type UseFormReturn, useFormState } from 'react-hook-form'
import { Field } from '@/shared/ui/form/field'

export type FormFieldProps<Values extends FieldValues> = Omit<ComponentProps<typeof Field>, 'error'> & {
  form: UseFormReturn<Values>
  name: Path<Values>
}

/**
 * It subscribes to the error itself. A group of fields receives the same `form` on every render, so the React
 * Compiler does not render it again on its own.
 */
export function FormField<Values extends FieldValues>({ form, name, ...field }: FormFieldProps<Values>) {
  const { errors } = useFormState({ control: form.control, name })
  const error: { message?: string } | undefined = get(errors, name)

  return <Field {...field} error={error?.message} />
}
