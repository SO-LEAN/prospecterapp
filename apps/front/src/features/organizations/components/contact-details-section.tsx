import { useTranslation } from 'react-i18next'
import { SectionForm } from '@/shared/forms/section-form'
import { countryName } from '@/shared/lib/countries'
import { telUrl } from '@/shared/lib/format'
import { Detail } from '@/shared/ui/detail'
import { EditableSection } from '@/shared/ui/editable-section'
import { ExternalLinks } from '@/shared/ui/external-links'
import { useChangeContactDetails } from '../mutations'
import {
  OrganizationContactDetailsFields,
  organizationContactDetailsFields,
  organizationContactDetailsSchema,
  toOrganizationContactDetails,
  toOrganizationContactDetailsValues,
} from '../organization-contact-details'
import type { Organization } from '../queries'
import { Website } from './organization-on-the-web'

export function ContactDetailsSection({ organization }: { organization: Organization }) {
  const { t } = useTranslation()
  const change = useChangeContactDetails()
  const contact = organization.contactDetails

  return (
    <EditableSection
      title={t('organizations.sections.contactDetails')}
      editable={Boolean(organization._links.changeContactDetails)}
      editor={(close) => (
        <SectionForm
          schema={organizationContactDetailsSchema}
          defaultValues={toOrganizationContactDetailsValues(contact)}
          fields={organizationContactDetailsFields}
          revision={organization.revision}
          columns={1}
          save={(values, revision) =>
            change.mutateAsync({
              link: organization._links.changeContactDetails,
              params: { query: { revision } },
              body: toOrganizationContactDetails(values),
            })
          }
          onDone={close}
        >
          {(form) => <OrganizationContactDetailsFields form={form} />}
        </SectionForm>
      )}
    >
      <Detail label={t('fields.email')} invitation={t('fields.invitations.email')} field="email">
        {contact.email && (
          <a href={`mailto:${contact.email}`} className="text-primary hover:underline">
            {contact.email}
          </a>
        )}
      </Detail>
      <Detail
        label={t('fields.phoneNumber')}
        invitation={t('fields.invitations.phoneNumber')}
        field="phoneNumber"
      >
        {contact.phoneNumber && (
          <a href={telUrl(contact.phoneNumber)} className="hover:underline">
            {contact.phoneNumber}
          </a>
        )}
      </Detail>
      <Detail label={t('fields.language')} invitation={t('fields.invitations.language')} field="language">
        {countryName(contact.language)}
      </Detail>
      <Detail label={t('fields.links')} invitation={t('fields.invitations.links')} field="links">
        {contact.links.length > 0 && <ExternalLinks links={contact.links} masked={false} />}
      </Detail>
      <Detail label={t('fields.website')} invitation={t('fields.invitations.website')} field="website">
        {contact.website && <Website site={contact.website} />}
      </Detail>
    </EditableSection>
  )
}
