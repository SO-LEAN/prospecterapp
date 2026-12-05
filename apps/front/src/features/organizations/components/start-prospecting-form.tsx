import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { Controller, useWatch } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { applyViolations, isProblem, messageOf, type Problem } from '@/shared/api/problem'
import { AddressFields } from '@/shared/forms/address'
import { FormField } from '@/shared/forms/form-field'
import { useGuardedForm } from '@/shared/forms/guarded-form'
import { LegalIdentityFields } from '@/shared/forms/legal-identity'
import { under } from '@/shared/forms/section-form'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { Input } from '@/shared/ui/input'
import { Textarea } from '@/shared/ui/textarea'
import { type OrganizationClues, organizationCluesOf } from '../identification'
import { OrganizationContactDetailsFields } from '../organization-contact-details'
import type { Establishment, StartProspectingInput } from '../queries'
import {
  emptyStartProspecting,
  type StartProspectingValues,
  startProspectingFields,
  startProspectingSchema,
  toStartProspectingInput,
} from '../schema'
import { EstablishmentSearch } from './establishment-search'
import { HoldingField } from './holding-field'

type Props = {
  onSubmit: (input: StartProspectingInput) => Promise<unknown>
  onCancel: () => void
  /** The tags to put on the organization once it is created. The member chooses them in the field that the page gives. */
  tags?: React.ReactNode
  /** What the page shows of the organizations that the one being typed may be. */
  alreadyKnown?: (clues: OrganizationClues) => React.ReactNode
}

export function StartProspectingForm({ onSubmit, onCancel, tags, alreadyKnown }: Props) {
  const { t } = useTranslation()
  const [globalErrors, setGlobalErrors] = useState<string[]>([])
  const form = useGuardedForm<StartProspectingValues>({
    resolver: zodResolver(startProspectingSchema),
    defaultValues: emptyStartProspecting(),
  })
  const { isSubmitting, isDirty } = form.formState
  const [name, email, links, website, city] = useWatch({
    control: form.control,
    name: [
      'legalIdentity.corporateName',
      'contactDetails.email',
      'contactDetails.links',
      'contactDetails.website',
      'address.city',
    ],
  })

  const fillFrom = (establishment: Establishment) => {
    const filled = { shouldDirty: true, shouldValidate: true }
    form.setValue('legalIdentity.corporateName', establishment.name, filled)
    form.setValue('legalIdentity.siret', establishment.siret, filled)
    form.setValue('address.street', establishment.street ?? '', filled)
    form.setValue('address.postalCode', establishment.postalCode ?? '', filled)
    form.setValue('address.city', establishment.city ?? '', filled)
    form.setValue('address.country', establishment.country ?? null, filled)
  }

  const submit = form.handleSubmit(async (values) => {
    setGlobalErrors([])
    try {
      await onSubmit(toStartProspectingInput(values))
    } catch (error) {
      if (isTheHoldingNotFound(error)) {
        form.setError('holding', { type: 'server', message: messageOf(error) })
        return
      }
      setGlobalErrors(applyViolations(error, form.setError, startProspectingFields))
    }
  })

  return (
    <form onSubmit={submit} noValidate className="space-y-6">
      {globalErrors.length > 0 && (
        <Alert variant="destructive">
          <AlertDescription>{globalErrors.join(' ')}</AlertDescription>
        </Alert>
      )}

      <Section title={t('organizations.sections.legalIdentity')}>
        <LegalIdentityFields form={form} path={under<StartProspectingValues>('legalIdentity')} />
        <FormField
          form={form}
          name="legalIdentity.siret"
          label={t('fields.siret')}
          optional={t('common.optional')}
          className="sm:col-span-2"
        >
          <Input {...form.register('legalIdentity.siret')} inputMode="numeric" />
        </FormField>
        <div className="-mt-2 sm:col-span-2">
          <EstablishmentSearch
            searched={{ name: name.trim() }}
            disabled={name.trim() === ''}
            onChoose={fillFrom}
          />
        </div>
      </Section>
      <Section title={t('organizations.sections.contactDetails')}>
        <OrganizationContactDetailsFields
          form={form}
          path={under<StartProspectingValues>('contactDetails')}
        />
      </Section>
      {alreadyKnown?.(organizationCluesOf({ name, email, links, website, city }))}
      <Section title={t('organizations.sections.address')}>
        <AddressFields form={form} path={under<StartProspectingValues>('address')} />
      </Section>
      <Section title={t('organizations.sections.holding')}>
        <Controller
          control={form.control}
          name="holding"
          render={({ field: { value, onChange } }) => (
            <FormField
              form={form}
              name="holding"
              label={t('organizations.sections.holding')}
              optional={t('common.optional')}
              className="sm:col-span-2"
            >
              <HoldingField value={value} onChange={onChange} />
            </FormField>
          )}
        />
      </Section>
      {tags && <Section title={t('organizations.sections.tags')}>{tags}</Section>}
      <Section title={t('organizations.sections.observations')}>
        <FormField
          form={form}
          name="observations"
          label={t('fields.observations')}
          optional={t('common.optional')}
          className="sm:col-span-2"
        >
          <Textarea rows={4} {...form.register('observations')} />
        </FormField>
      </Section>

      <div className="sticky bottom-[var(--tab-bar,0px)] -mx-4 flex justify-end gap-2 border-t bg-background/80 px-4 py-4 backdrop-blur md:mx-0 md:rounded-xl md:border">
        <Button type="button" variant="ghost" onClick={onCancel}>
          {t('common.cancel')}
        </Button>
        <Button type="submit" disabled={isSubmitting || !isDirty}>
          {isSubmitting ? t('common.saving') : t('organizations.start.submit')}
        </Button>
      </div>
    </form>
  )
}

/** Starting to prospect looks up one organization only, the holding. So a 404 means the API did not find the holding. */
const isTheHoldingNotFound = (error: unknown): error is Problem => isProblem(error) && error.status === 404

function Section({ title, children }: { title: string; children: React.ReactNode }) {
  return (
    <Card>
      <CardHeader>
        <CardTitle>{title}</CardTitle>
      </CardHeader>
      <CardContent className="grid grid-cols-1 gap-5 sm:grid-cols-2">{children}</CardContent>
    </Card>
  )
}
