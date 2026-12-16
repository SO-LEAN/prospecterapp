import { zodResolver } from '@hookform/resolvers/zod'
import { useInfiniteQuery } from '@tanstack/react-query'
import { type Ref, useState } from 'react'
import { Controller, type UseFormReturn, useFormState } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import type { Link } from '@/shared/api/commands'
import { FormField } from '@/shared/forms/form-field'
import { useGuardedForm } from '@/shared/forms/guarded-form'
import { i18n } from '@/shared/i18n'
import { Button } from '@/shared/ui/button'
import { Checkbox } from '@/shared/ui/checkbox'
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/shared/ui/dialog'
import { Label } from '@/shared/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/shared/ui/select'
import { useSignUpDecision } from '../mutations'
import { accountSlicesQuery, type ListedAccount } from '../queries'

/** The roles a member works with, besides signing in, in the order the team shows them. */
const ROLES = ['prospector', 'personalData', 'administrator'] as const

const attachmentSchema = z.object({
  account: z
    .string()
    .min(1, { error: () => i18n.t('superAdministrator.signUps.attachment.chooseAnAccount') }),
  roles: z
    .array(z.enum(ROLES))
    .min(1, { error: () => i18n.t('superAdministrator.signUps.attachment.chooseARole') }),
})
type AttachmentValues = z.infer<typeof attachmentSchema>

type Props = { name: string; link: Link; disabled: boolean }

/**
 * Attaches a sign-up to an account that already uses Prospecter, instead of opening one. The super administrator
 * chooses the account and the roles the person works with there.
 */
export function AttachmentToAnAccount({ name, link, disabled }: Props) {
  const { t } = useTranslation()
  const [open, setOpen] = useState(false)

  return (
    <Dialog open={open} onOpenChange={setOpen}>
      <DialogTrigger asChild>
        <Button variant="outline" disabled={disabled}>
          {t('superAdministrator.signUps.attach')}
        </Button>
      </DialogTrigger>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('superAdministrator.signUps.attachment.title', { name })}</DialogTitle>
          <DialogDescription>{t('superAdministrator.signUps.attachment.description')}</DialogDescription>
        </DialogHeader>
        <AttachmentForm link={link} onAttached={() => setOpen(false)} />
      </DialogContent>
    </Dialog>
  )
}

function AttachmentForm({ link, onAttached }: { link: Link; onAttached: () => void }) {
  const { t } = useTranslation()
  const attach = useSignUpDecision('attachSignUp')
  const form = useGuardedForm<AttachmentValues>({
    resolver: zodResolver(attachmentSchema),
    defaultValues: { account: '', roles: [] },
  })
  const { isSubmitting } = useFormState({ control: form.control })

  const submit = form.handleSubmit(async (values) => {
    await attach.mutateAsync({ link, body: values })
    onAttached()
  })

  return (
    <form onSubmit={submit} noValidate className="space-y-4">
      <AccountField form={form} />
      <RolesField form={form} />
      <DialogFooter>
        <DialogClose asChild>
          <Button variant="ghost">{t('common.cancel')}</Button>
        </DialogClose>
        <Button type="submit" disabled={isSubmitting}>
          {t('superAdministrator.signUps.attach')}
        </Button>
      </DialogFooter>
    </form>
  )
}

function AccountField({ form }: { form: UseFormReturn<AttachmentValues> }) {
  const { t } = useTranslation()
  const slices = useInfiniteQuery(accountSlicesQuery())
  const accounts = slices.data?.pages.flatMap((slice) => slice.items) ?? []

  return (
    <div className="space-y-2">
      <Controller
        control={form.control}
        name="account"
        render={({ field: { value, onChange, ref } }) => (
          <FormField form={form} name="account" label={t('superAdministrator.signUps.attachment.account')}>
            <AccountSelect ref={ref} value={value} onChange={onChange} accounts={accounts} />
          </FormField>
        )}
      />
      {slices.hasNextPage && (
        <Button
          type="button"
          variant="link"
          className="h-auto p-0"
          disabled={slices.isFetchingNextPage}
          onClick={() => void slices.fetchNextPage()}
        >
          {t('superAdministrator.signUps.attachment.moreAccounts')}
        </Button>
      )}
    </div>
  )
}

type AccountSelectProps = {
  ref?: Ref<HTMLButtonElement>
  id?: string
  value: string
  onChange: (account: string) => void
  accounts: ListedAccount[]
  'aria-invalid'?: boolean
  'aria-describedby'?: string
}

/** The list of the accounts. Its field gives its label and its error to the trigger. */
function AccountSelect({ ref, value, onChange, accounts, ...trigger }: AccountSelectProps) {
  const { t } = useTranslation()

  return (
    <Select value={value} onValueChange={onChange}>
      <SelectTrigger ref={ref} className="w-full" {...trigger}>
        <SelectValue />
      </SelectTrigger>
      <SelectContent>
        {accounts.map((account) => (
          <SelectItem key={account.id} value={account.id}>
            {account.corporateName ?? t('superAdministrator.signUps.unnamed')}
          </SelectItem>
        ))}
      </SelectContent>
    </Select>
  )
}

function RolesField({ form }: { form: UseFormReturn<AttachmentValues> }) {
  const { t } = useTranslation()
  const { errors } = useFormState({ control: form.control, name: 'roles' })

  return (
    <Controller
      control={form.control}
      name="roles"
      render={({ field: { value, onChange } }) => (
        <fieldset className="space-y-2">
          <legend className="font-medium text-sm">{t('superAdministrator.signUps.attachment.roles')}</legend>
          <div className="flex flex-wrap gap-4 text-sm">
            {ROLES.map((role) => (
              <div key={role} className="flex items-center gap-2">
                <Checkbox
                  id={`attached-role-${role}`}
                  checked={value.includes(role)}
                  onCheckedChange={(checked) =>
                    onChange(ROLES.filter((one) => (one === role ? checked === true : value.includes(one))))
                  }
                />
                <Label htmlFor={`attached-role-${role}`}>{t(`settings.team.roles.${role}`)}</Label>
              </div>
            ))}
          </div>
          {errors.roles?.message && <p className="text-destructive text-xs">{errors.roles.message}</p>}
        </fieldset>
      )}
    />
  )
}
