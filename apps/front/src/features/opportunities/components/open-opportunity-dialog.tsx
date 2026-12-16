import { zodResolver } from '@hookform/resolvers/zod'
import { Building2 } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { applyViolations } from '@/shared/api/problem'
import { Choice, Choices } from '@/shared/forms/choices'
import { FormField } from '@/shared/forms/form-field'
import { useGuardedForm } from '@/shared/forms/guarded-form'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { Detail } from '@/shared/ui/detail'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/shared/ui/dialog'
import { Input } from '@/shared/ui/input'
import { useOpenOpportunity } from '../mutations'
import { type OpeningValues, openingFields, openingSchema } from '../schema'

type Named = { id: string; name: string }

/**
 * What the gesture proposes: the organizations to choose from, the first one by default, the interlocutor, and the
 * exchange the opportunity comes from.
 */
export type Proposed = { organizations: Named[]; interlocutor?: Named; exchangeId?: string }

type Props = {
  /** The link that opens an opportunity, which the card or the exchange offers. */
  link: Link | undefined
  proposed: Proposed
  open: boolean
  onClose: () => void
}

/** Opens an opportunity at the discovery stage, named by the member, with what the gesture proposes. */
export function OpenOpportunityDialog({ link, proposed, open, onClose }: Props) {
  const { t } = useTranslation()

  return (
    <Dialog open={open} onOpenChange={(opened) => !opened && onClose()}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('opportunities.open')}</DialogTitle>
          <DialogDescription>{t('opportunities.openDescription')}</DialogDescription>
        </DialogHeader>
        {proposed.organizations.length > 0 ? (
          <OpeningForm link={link} proposed={proposed} onDone={onClose} />
        ) : (
          <NoOrganization onDone={onClose} />
        )}
      </DialogContent>
    </Dialog>
  )
}

/** An opportunity deals with an organization: a contact who belongs to none has none to propose. */
function NoOrganization({ onDone }: { onDone: () => void }) {
  const { t } = useTranslation()

  return (
    <>
      <p className="text-sm">{t('opportunities.noOrganization')}</p>
      <DialogFooter>
        <Button type="button" variant="outline" onClick={onDone}>
          {t('common.close')}
        </Button>
      </DialogFooter>
    </>
  )
}

type FormProps = { link: Link | undefined; proposed: Proposed; onDone: () => void }

function OpeningForm({ link, proposed: { organizations, interlocutor, exchangeId }, onDone }: FormProps) {
  const { t } = useTranslation()
  const openOpportunity = useOpenOpportunity()
  const [globalErrors, setGlobalErrors] = useState<string[]>([])
  const form = useGuardedForm<OpeningValues>({
    resolver: zodResolver(openingSchema),
    defaultValues: { name: '', organizationId: organizations[0]?.id ?? '' },
  })

  const submit = form.handleSubmit(async (values) => {
    setGlobalErrors([])
    try {
      await openOpportunity.mutateAsync({
        link,
        body: {
          name: values.name,
          organizationId: values.organizationId,
          interlocutorId: interlocutor?.id ?? null,
          exchangeId: exchangeId ?? null,
          endClientId: null,
          dailyRate: null,
          startsOn: null,
          days: null,
        },
      })
      onDone()
    } catch (error) {
      setGlobalErrors(applyViolations(error, form.setError, openingFields))
    }
  })

  return (
    <form onSubmit={submit} noValidate className="space-y-4">
      {globalErrors.length > 0 && (
        <Alert variant="destructive">
          <AlertDescription>{globalErrors.join(' ')}</AlertDescription>
        </Alert>
      )}
      {organizations.length > 1 ? (
        <Choices legend={t('opportunities.organization')}>
          {organizations.map((organization) => (
            <Choice
              key={organization.id}
              icon={Building2}
              label={organization.name}
              value={organization.id}
              {...form.register('organizationId')}
            />
          ))}
        </Choices>
      ) : (
        <Detail label={t('opportunities.organization')}>{organizations[0]?.name}</Detail>
      )}
      {interlocutor && <Detail label={t('opportunities.interlocutor')}>{interlocutor.name}</Detail>}
      <FormField form={form} name="name" label={t('opportunities.name')}>
        <Input autoFocus {...form.register('name')} />
      </FormField>
      <DialogFooter>
        <Button type="button" variant="outline" onClick={onDone}>
          {t('common.cancel')}
        </Button>
        <Button type="submit" disabled={form.formState.isSubmitting}>
          {t('opportunities.confirmOpen')}
        </Button>
      </DialogFooter>
    </form>
  )
}
