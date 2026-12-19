import { zodResolver } from '@hookform/resolvers/zod'
import { useQueryClient } from '@tanstack/react-query'
import { useNavigate } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { fetchClient } from '@/shared/api/client'
import { isProblem, messageOf } from '@/shared/api/problem'
import { useImpersonation } from '@/shared/auth/impersonation'
import { FormField } from '@/shared/forms/form-field'
import { useGuardedForm } from '@/shared/forms/guarded-form'
import { Button } from '@/shared/ui/button'
import { Input } from '@/shared/ui/input'
import { type MemberLookupValues, memberLookupSchema } from '../schema'

/**
 * Finds the member who signs in with an email, then takes their place: what the tab read as the super administrator is
 * forgotten, and Prospecter opens as the member sees it.
 */
export function TakeAMembersPlaceForm() {
  const { t } = useTranslation()
  const queryClient = useQueryClient()
  const navigate = useNavigate()
  const start = useImpersonation((state) => state.start)
  const form = useGuardedForm<MemberLookupValues>({
    resolver: zodResolver(memberLookupSchema),
    defaultValues: { loginEmail: '' },
  })

  const submit = form.handleSubmit(async ({ loginEmail }) => {
    const { data, error } = await fetchClient.GET('/api/members', { params: { query: { loginEmail } } })
    if (!data) {
      if (isProblem(error)) form.setError('loginEmail', { type: 'server', message: messageOf(error) })
      return
    }
    start({ id: data.id, loginEmail })
    queryClient.clear()
    await navigate({ to: '/' })
  })

  return (
    <form onSubmit={submit} noValidate className="grid max-w-md gap-4">
      <FormField form={form} name="loginEmail" label={t('superAdministrator.members.loginEmail')}>
        <Input type="email" autoComplete="off" {...form.register('loginEmail')} />
      </FormField>
      <Button type="submit" disabled={form.formState.isSubmitting}>
        {t('superAdministrator.members.takeTheirPlace')}
      </Button>
    </form>
  )
}
