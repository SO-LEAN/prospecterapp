import { useTranslation } from 'react-i18next'
import { FormField } from '@/shared/forms/form-field'
import { LegalIdentityFields } from '@/shared/forms/legal-identity'
import { SectionForm } from '@/shared/forms/section-form'
import { Detail } from '@/shared/ui/detail'
import { EditableSection } from '@/shared/ui/editable-section'
import { Input } from '@/shared/ui/input'
import { useReviseLegalIdentity } from '../mutations'
import type { Organization } from '../queries'
import {
  organizationIdentityFields,
  organizationIdentitySchema,
  toOrganizationIdentity,
  toOrganizationIdentityValues,
} from '../schema'
import { establishmentPage, spacedSiret } from '../siret'
import { EstablishmentSearch } from './establishment-search'

export function LegalIdentitySection({ organization }: { organization: Organization }) {
  const { t } = useTranslation()
  const revise = useReviseLegalIdentity()
  const identity = organization.legalIdentity

  return (
    <EditableSection
      title={t('organizations.sections.legalIdentity')}
      editable={Boolean(organization._links.reviseLegalIdentity)}
      editor={(close) => (
        <SectionForm
          schema={organizationIdentitySchema}
          defaultValues={toOrganizationIdentityValues(identity)}
          fields={organizationIdentityFields}
          revision={organization.revision}
          save={(values, revision) =>
            revise.mutateAsync({
              link: organization._links.reviseLegalIdentity,
              params: { query: { revision } },
              body: toOrganizationIdentity(values),
            })
          }
          onDone={close}
        >
          {(form) => (
            <>
              <LegalIdentityFields form={form} />
              <FormField
                form={form}
                name="siret"
                label={t('fields.siret')}
                optional={t('common.optional')}
                className="sm:col-span-2"
              >
                <Input {...form.register('siret')} inputMode="numeric" />
              </FormField>
              {organization._links.searchEstablishments && (
                <div className="-mt-2 sm:col-span-2">
                  <EstablishmentSearch
                    searched={{ organizationId: organization.id }}
                    onChoose={({ siret }) => form.setValue('siret', siret, { shouldDirty: true })}
                  />
                </div>
              )}
            </>
          )}
        </SectionForm>
      )}
    >
      <Detail
        label={t('fields.corporateName')}
        invitation={t('fields.invitations.corporateName')}
        field="corporateName"
      >
        {identity.corporateName}
      </Detail>
      <Detail label={t('fields.form')} invitation={t('fields.invitations.form')} field="form">
        {identity.form}
      </Detail>
      <Detail label={t('fields.type')} invitation={t('fields.invitations.type')} field="type">
        {identity.type}
      </Detail>
      <Detail label={t('fields.siret')} invitation={t('fields.invitations.siret')} field="siret">
        {identity.siret && (
          <a
            href={establishmentPage(identity.siret)}
            target="_blank"
            rel="noreferrer"
            className="underline-offset-4 hover:underline"
          >
            {spacedSiret(identity.siret)}
          </a>
        )}
      </Detail>
    </EditableSection>
  )
}
