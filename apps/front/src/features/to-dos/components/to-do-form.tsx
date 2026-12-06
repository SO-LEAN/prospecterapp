import { zodResolver } from '@hookform/resolvers/zod'
import { Building2, UserRound } from 'lucide-react'
import { useEffect, useState } from 'react'
import { useFormState } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { applyViolations } from '@/shared/api/problem'
import { Choice, Choices } from '@/shared/forms/choices'
import { DateTimeField } from '@/shared/forms/date-time-field'
import { FormField } from '@/shared/forms/form-field'
import { useGuardedForm } from '@/shared/forms/guarded-form'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { Input } from '@/shared/ui/input'
import type { ToDoInput } from '../queries'
import { contactIdOf, ITSELF, newToDo, type ToDoValues, toDoFields, toDoSchema, toToDoInput } from '../schema'

/** Who a to-do can be for on an organization's card: the organization itself, first and by default, or one of its contacts. */
/** Whom a to-do may be for: the organization, or one of its contacts, through the link that notes a to-do for them. */
export type Recipients = { organization: string; contacts: { id: string; name: string; noteToDo: Link }[] }

/** Gets the to-do and the contact chosen. The contact is null for the organization itself, or when the form offers no choice. */
type Submit = (toDo: ToDoInput, contactId: string | null) => Promise<unknown>

type Props = {
  onSubmit: Submit
  submitLabel: string
  onCancel: () => void
  /** The to-do to revise. Without it, a new to-do is due tomorrow. */
  defaultValues?: ToDoValues
  /** Logs the new to-do and readies the form for another one. The form offers it beside the submit button. */
  onSubmitThenAnother?: Submit
  /** Without them, or without a contact among them, the form offers no choice of whom the to-do is for. */
  recipients?: Recipients
}

/** What there is to do, then its day in the date picker, « Aujourd’hui » among its shortcuts, and an hour when it matters. The text has the focus once the form opens. */
export function ToDoForm({
  onSubmit,
  submitLabel,
  onCancel,
  defaultValues,
  onSubmitThenAnother,
  recipients,
}: Props) {
  const { t } = useTranslation()
  const [globalErrors, setGlobalErrors] = useState<string[]>([])
  const form = useGuardedForm<ToDoValues>({
    resolver: zodResolver(toDoSchema),
    defaultValues: defaultValues ?? newToDo(new Date()),
  })
  const { isSubmitting } = useFormState({ control: form.control })

  useEffect(() => {
    form.setFocus('text')
  }, [form])

  const submitBy = (send: Submit) =>
    form.handleSubmit(async (values) => {
      setGlobalErrors([])
      try {
        await send(toToDoInput(values), contactIdOf(values))
      } catch (error) {
        setGlobalErrors(applyViolations(error, form.setError, toDoFields))
      }
    })

  return (
    <form onSubmit={submitBy(onSubmit)} noValidate className="space-y-2">
      {globalErrors.length > 0 && (
        <Alert variant="destructive">
          <AlertDescription>{globalErrors.join(' ')}</AlertDescription>
        </Alert>
      )}
      {recipients && recipients.contacts.length > 0 && (
        <Choices legend={t('toDos.for')}>
          <Choice
            icon={Building2}
            label={recipients.organization}
            value={ITSELF}
            {...form.register('forContact')}
          />
          {recipients.contacts.map((contact) => (
            <Choice
              key={contact.id}
              icon={UserRound}
              label={contact.name}
              value={contact.id}
              {...form.register('forContact')}
            />
          ))}
        </Choices>
      )}
      <div className="grid grid-cols-1 gap-2 sm:grid-cols-[minmax(0,1fr)_auto]">
        <FormField form={form} name="text" label={t('toDos.text')}>
          <Input placeholder={t('toDos.textPlaceholder')} {...form.register('text')} />
        </FormField>
        <DateTimeField
          form={form}
          dayName="dueOn"
          timeName="dueAt"
          label={t('toDos.dueOn')}
          timeOptional
          offersToday
        />
      </div>
      <div className="flex flex-wrap items-center gap-2">
        {onSubmitThenAnother && (
          <Button
            type="button"
            variant="link"
            className="px-0"
            disabled={isSubmitting}
            onClick={submitBy(onSubmitThenAnother)}
          >
            {t('toDos.addAnother')}
          </Button>
        )}
        <div className="ml-auto flex gap-2">
          <Button type="button" variant="ghost" onClick={onCancel}>
            {t('common.cancel')}
          </Button>
          <Button type="submit" disabled={isSubmitting}>
            {isSubmitting ? t('common.saving') : submitLabel}
          </Button>
        </div>
      </div>
    </form>
  )
}
