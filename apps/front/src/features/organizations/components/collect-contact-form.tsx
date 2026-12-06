import { zodResolver } from '@hookform/resolvers/zod'
import { useEffect, useState } from 'react'
import { Controller, useWatch } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { applyViolations } from '@/shared/api/problem'
import { CivilityField } from '@/shared/forms/civility'
import { FormField } from '@/shared/forms/form-field'
import { type FormLayout, inACard } from '@/shared/forms/form-layout'
import { useGuardedForm } from '@/shared/forms/guarded-form'
import { PersonContactDetailsFields } from '@/shared/forms/person-contact-details'
import { PersonNameFields } from '@/shared/forms/person-name'
import { under } from '@/shared/forms/section-form'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { useOpening } from '@/shared/ui/editable-section'
import { Input } from '@/shared/ui/input'
import {
  type CollectContactValues,
  collectContactFields,
  collectContactSchema,
  emptyCollectContact,
  toCollectContactInput,
} from '../contact-schema'
import { type PersonClues, personCluesOf } from '../identification'
import type { CollectContactInput } from '../queries'
import { OrganizationChoice } from './organization-choice'

type Props = {
  organizationId?: string
  onSubmit: (input: CollectContactInput) => Promise<unknown>
  onCancel: () => void
  layout?: FormLayout
  /** What the page shows of the contacts that the person being typed may be. */
  alreadyKnown?: (clues: PersonClues) => React.ReactNode
}

/**
 * Collects a new contact for this organization. Without one, the form chooses it first. Opened in a section's editor,
 * it focuses the first name. It lays itself out for a card by default.
 */
export function CollectContactForm({
  organizationId,
  onSubmit,
  onCancel,
  layout: { spacing, Group, Actions } = inACard,
  alreadyKnown,
}: Props) {
  const { t } = useTranslation()
  const [globalErrors, setGlobalErrors] = useState<string[]>([])
  const form = useGuardedForm<CollectContactValues>({
    resolver: zodResolver(collectContactSchema),
    defaultValues: emptyCollectContact(organizationId),
  })
  const { isSubmitting, isDirty } = form.formState
  const opening = useOpening()

  useEffect(() => {
    if (opening) {
      form.setFocus('name.firstName')
    }
  }, [form, opening])
  const [firstName, lastName, email, phoneNumber, links] = useWatch({
    control: form.control,
    name: [
      'name.firstName',
      'name.lastName',
      'contactDetails.email',
      'contactDetails.phoneNumber',
      'contactDetails.links',
    ],
  })

  const submit = form.handleSubmit(async (values) => {
    setGlobalErrors([])
    try {
      await onSubmit(toCollectContactInput(values))
    } catch (error) {
      setGlobalErrors(applyViolations(error, form.setError, collectContactFields))
    }
  })

  return (
    <form onSubmit={submit} noValidate className={spacing}>
      {globalErrors.length > 0 && (
        <Alert variant="destructive">
          <AlertDescription>{globalErrors.join(' ')}</AlertDescription>
        </Alert>
      )}

      {organizationId === undefined && (
        <Group title={t('organizations.contacts.organization')}>
          <Controller
            control={form.control}
            name="organizationId"
            render={({ field: { onChange } }) => (
              <FormField
                form={form}
                name="organizationId"
                label={t('organizations.contacts.organization')}
                className="sm:col-span-2"
              >
                <OrganizationChoice onChoose={onChange} />
              </FormField>
            )}
          />
        </Group>
      )}
      <Group title={t('organizations.contacts.identity')}>
        <PersonNameFields form={form} path={under<CollectContactValues>('name')} />
        <CivilityField form={form} name="title" />
        <FormField
          form={form}
          name="jobTitle"
          label={t('fields.jobTitle')}
          optional={t('common.optional')}
          className="sm:col-span-2"
        >
          <Input autoComplete="organization-title" {...form.register('jobTitle')} />
        </FormField>
      </Group>
      <Group title={t('organizations.sections.contactDetails')}>
        <PersonContactDetailsFields form={form} path={under<CollectContactValues>('contactDetails')} />
      </Group>
      {alreadyKnown?.(personCluesOf({ firstName, lastName, email, phoneNumber, links }))}

      <Actions>
        <Button type="button" variant="ghost" onClick={onCancel}>
          {t('common.cancel')}
        </Button>
        <Button type="submit" disabled={isSubmitting || !isDirty}>
          {isSubmitting ? t('common.saving') : t('organizations.contacts.collectSubmit')}
        </Button>
      </Actions>
    </form>
  )
}
