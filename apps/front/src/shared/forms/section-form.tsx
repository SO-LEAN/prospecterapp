import { zodResolver } from '@hookform/resolvers/zod'
import { type ReactNode, useEffect, useState } from 'react'
import type { DefaultValues, FieldValues, Path, UseFormReturn, UseFormSetError } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import type { z } from 'zod'
import { applyViolations } from '@/shared/api/problem'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { useOpening } from '@/shared/ui/editable-section'
import { useGuardedForm } from './guarded-form'

/**
 * One column is a flex column, not a grid: a field that spans two columns of a grid, such as the links, would add a
 * second one.
 */
const LAYOUT_OF_THE_FIELDS: Record<1 | 2, string> = {
  1: 'flex flex-col gap-5',
  2: 'grid grid-cols-1 gap-5 sm:grid-cols-2',
}

type Props<Values extends FieldValues> = {
  schema: z.ZodType<Values, Values>
  defaultValues: DefaultValues<Values>
  /** Its fields, in the order it shows them. */
  fields: readonly [Path<Values>, ...Path<Values>[]]
  /** The read record's revision, sent back with the change (ADR 0187). */
  revision?: number
  /**
   * Pass 1 when the form sits in a narrow place, such as a card's rail. By default, the form lays its fields in two
   * columns from a small screen up.
   */
  columns?: 1 | 2
  save: (values: Values, revision: number | undefined) => Promise<unknown>
  onDone: () => void
  /**
   * Tells a refusal that does not come from the API, such as the user pool's: sets its fields' errors and returns
   * the messages that belong to no field.
   */
  refusalOf?: (error: unknown, setError: UseFormSetError<Values>) => string[]
  /** What the submit button says, when the form does more than save: « Inviter ». */
  submitLabel?: string
  children: (form: UseFormReturn<Values>) => ReactNode
}

/**
 * One intention's small form. It validates like the API, sends alone and closes once saved. The API's violations land
 * on their fields, and the others land above the form. It saves on the revision of the record it opened on, not on a
 * revision read since. So a change made meanwhile is refused instead of overwritten.
 */
export function SectionForm<Values extends FieldValues>({
  schema,
  defaultValues,
  fields,
  revision,
  columns = 2,
  save,
  onDone,
  refusalOf = (error, setError) => applyViolations(error, setError, fields),
  submitLabel,
  children,
}: Props<Values>) {
  const { t } = useTranslation()
  const [readRevision] = useState(revision)
  const [globalErrors, setGlobalErrors] = useState<string[]>([])
  const form = useGuardedForm<Values>({ resolver: zodResolver(schema), defaultValues })
  const { isSubmitting } = form.formState

  const opening = useOpening()
  const fieldToFocus = fields.find((field) => field === opening?.field) ?? fields[0]

  useEffect(() => {
    form.setFocus(fieldToFocus)
  }, [form, fieldToFocus])

  const submit = form.handleSubmit(async (values) => {
    setGlobalErrors([])
    try {
      await save(values, readRevision)
      onDone()
    } catch (error) {
      setGlobalErrors(refusalOf(error, form.setError))
    }
  })

  return (
    <form onSubmit={submit} noValidate className="space-y-5">
      {globalErrors.length > 0 && (
        <Alert variant="destructive">
          <AlertDescription>{globalErrors.join(' ')}</AlertDescription>
        </Alert>
      )}
      <div className={LAYOUT_OF_THE_FIELDS[columns]}>{children(form)}</div>
      <div className="flex justify-end gap-2">
        <Button type="button" variant="ghost" onClick={onDone}>
          {t('common.cancel')}
        </Button>
        <Button type="submit" disabled={isSubmitting}>
          {isSubmitting ? t('common.saving') : (submitLabel ?? t('common.save'))}
        </Button>
      </div>
    </form>
  )
}

/**
 * A group of fields, in a form of its own or nested in a bigger one. `path` gives each field's full path
 * (`(field) => field`, or `(field) => \`address.${field}\``).
 */
export type FieldsProps<Values extends FieldValues> = {
  form: UseFormReturn<Values>
  path?: (field: string) => Path<Values>
}

/** The group's fields are the form's fields. */
export const atRoot = <Values extends FieldValues>(field: string) => field as Path<Values>

/** The group's fields are nested under `prefix` in a bigger form. */
export const under =
  <Values extends FieldValues>(prefix: string) =>
  (field: string) =>
    `${prefix}.${field}` as Path<Values>
