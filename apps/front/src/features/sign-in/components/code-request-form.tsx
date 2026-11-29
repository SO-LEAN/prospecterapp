import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { FormField } from '@/shared/forms/form-field'
import { Button } from '@/shared/ui/button'
import { Input } from '@/shared/ui/input'
import { codeRequestRefusal } from '../refusals'
import { type CodeRequestValues, codeRequestSchema } from '../schema'
import { Refusal } from './refusal'

type Props = {
  /** Asks the user pool to email a code to the member who signs in with this email. The form shows its refusals. */
  onSubmit: (values: CodeRequestValues) => Promise<unknown>
}

export function CodeRequestForm({ onSubmit }: Props) {
  const { t } = useTranslation()
  const [refusal, setRefusal] = useState<string | null>(null)
  const form = useForm<CodeRequestValues>({
    resolver: zodResolver(codeRequestSchema),
    defaultValues: { email: '' },
  })

  const submit = form.handleSubmit(async (values) => {
    setRefusal(null)
    try {
      await onSubmit(values)
    } catch (error) {
      setRefusal(t(codeRequestRefusal(error)))
    }
  })

  return (
    <form onSubmit={submit} noValidate className="grid gap-4">
      <FormField form={form} name="email" label={t('signIn.email')}>
        <Input type="email" autoComplete="username" autoFocus {...form.register('email')} />
      </FormField>
      <Button type="submit" className="w-full" disabled={form.formState.isSubmitting}>
        {form.formState.isSubmitting ? t('passwordReset.requesting') : t('passwordReset.request')}
      </Button>
      {refusal && <Refusal>{refusal}</Refusal>}
    </form>
  )
}
