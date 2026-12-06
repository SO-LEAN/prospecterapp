import { useQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { CivilityField, civilitySchema, UNKNOWN_CIVILITY } from '@/shared/forms/civility'
import { FormField } from '@/shared/forms/form-field'
import {
  PersonContactDetailsFields,
  personContactDetailsFields,
  personContactDetailsSchema,
  toPersonContactDetails,
  toPersonContactDetailsValues,
} from '@/shared/forms/person-contact-details'
import {
  PersonNameFields,
  personNameFields,
  personNameSchema,
  toPersonName,
  toPersonNameValues,
} from '@/shared/forms/person-name'
import { SectionForm } from '@/shared/forms/section-form'
import { orNull } from '@/shared/forms/text'
import { countryName } from '@/shared/lib/countries'
import { Detail } from '@/shared/ui/detail'
import { EditableSection } from '@/shared/ui/editable-section'
import { ExternalLinks } from '@/shared/ui/external-links'
import { Input } from '@/shared/ui/input'
import {
  useChangeContactDetailsOfContact,
  useChangeJobTitle,
  useChangeTitle,
  useRenameContact,
} from '../mutations'
import { type Contact, organizationsOfContactQuery } from '../queries'
import { jobTitleSchema } from '../schema'

const nameAndTitleSchema = personNameSchema.extend({ title: civilitySchema })

const nameAndTitleFields = [...personNameFields, 'title'] as const

/**
 * A contact's name, with their title beside it. The title is sent only when it changed. It is sent on the revision
 * that the rename answered.
 */
export function NameSection({ contact }: { contact: Contact }) {
  const { t } = useTranslation()
  const rename = useRenameContact()
  const changeTitle = useChangeTitle()
  const { title } = contact

  return (
    <EditableSection
      title={t('contacts.sections.name')}
      editable={Boolean(contact._links.rename)}
      editor={(close) => (
        <SectionForm
          schema={nameAndTitleSchema}
          defaultValues={{ ...toPersonNameValues(contact.name), title }}
          fields={nameAndTitleFields}
          revision={contact.revision}
          save={async (values, revision) => {
            const renamed = await rename.mutateAsync({
              link: contact._links.rename,
              params: { query: { revision } },
              body: toPersonName(values),
            })
            if (renamed._links.changeTitle && values.title !== title) {
              await changeTitle.mutateAsync({
                link: renamed._links.changeTitle,
                params: { query: { revision: renamed.revision } },
                body: { title: values.title },
              })
            }
          }}
          onDone={close}
        >
          {(form) => (
            <>
              <PersonNameFields form={form} />
              {contact._links.changeTitle && <CivilityField form={form} name="title" />}
            </>
          )}
        </SectionForm>
      )}
    >
      <Detail
        label={t('fields.civility')}
        invitation={contact._links.changeTitle ? t('fields.invitations.civility') : undefined}
        field="title"
      >
        {title !== UNKNOWN_CIVILITY && t(`civilities.${title}`)}
      </Detail>
      <Detail label={t('fields.firstName')} invitation={t('fields.invitations.firstName')} field="firstName">
        {contact.name.firstName}
      </Detail>
      <Detail label={t('fields.lastName')} invitation={t('fields.invitations.lastName')} field="lastName">
        {contact.name.lastName}
      </Detail>
    </EditableSection>
  )
}

export function JobTitleSection({ contact }: { contact: Contact }) {
  const { t } = useTranslation()
  const change = useChangeJobTitle()

  return (
    <EditableSection
      title={t('contacts.sections.jobTitle')}
      editable={Boolean(contact._links.changeJobTitle)}
      editor={(close) => (
        <SectionForm
          schema={jobTitleSchema}
          defaultValues={{ jobTitle: contact.jobTitle ?? '' }}
          fields={['jobTitle']}
          revision={contact.revision}
          columns={1}
          save={(values, revision) =>
            change.mutateAsync({
              link: contact._links.changeJobTitle,
              params: { query: { revision } },
              body: { jobTitle: orNull(values.jobTitle) },
            })
          }
          onDone={close}
        >
          {(form) => (
            <FormField form={form} name="jobTitle" label={t('fields.jobTitle')}>
              <Input autoComplete="organization-title" {...form.register('jobTitle')} />
            </FormField>
          )}
        </SectionForm>
      )}
    >
      <Detail label={t('fields.jobTitle')} invitation={t('fields.invitations.jobTitle')}>
        {contact.jobTitle}
      </Detail>
    </EditableSection>
  )
}

export function ContactDetailsSection({ contact }: { contact: Contact }) {
  const { t } = useTranslation()
  const change = useChangeContactDetailsOfContact()
  const details = contact.contactDetails

  return (
    <EditableSection
      title={t('contacts.sections.contactDetails')}
      editable={Boolean(contact._links.changeContactDetails)}
      editor={(close) => (
        <SectionForm
          schema={personContactDetailsSchema}
          defaultValues={toPersonContactDetailsValues(details)}
          fields={personContactDetailsFields}
          revision={contact.revision}
          columns={1}
          save={(values, revision) =>
            change.mutateAsync({
              link: contact._links.changeContactDetails,
              params: { query: { revision } },
              body: toPersonContactDetails(values),
            })
          }
          onDone={close}
        >
          {(form) => <PersonContactDetailsFields form={form} />}
        </SectionForm>
      )}
    >
      <Detail label={t('fields.email')} invitation={t('fields.invitations.email')} field="email">
        {details.email &&
          (contact.masked ? (
            details.email
          ) : (
            <a href={`mailto:${details.email}`} className="text-primary hover:underline">
              {details.email}
            </a>
          ))}
      </Detail>
      <Detail
        label={t('fields.phoneNumber')}
        invitation={t('fields.invitations.phoneNumber')}
        field="phoneNumber"
      >
        {details.phoneNumber}
      </Detail>
      <Detail label={t('fields.language')} invitation={t('fields.invitations.language')} field="language">
        {countryName(details.language)}
      </Detail>
      <Detail label={t('fields.links')} invitation={t('fields.invitations.links')} field="links">
        {details.links.length > 0 && <ExternalLinks links={details.links} masked={contact.masked} />}
      </Detail>
    </EditableSection>
  )
}

/**
 * The organizations the contact works for. The member attaches the contact from the organization, and removes them
 * there.
 */
export function OrganizationsSection({ contact }: { contact: Contact }) {
  const { t } = useTranslation()
  const organizations = useQuery(organizationsOfContactQuery(contact.id))

  return (
    <EditableSection title={t('contacts.sections.organizations')} editable={false} editor={() => null}>
      <ul className="space-y-1">
        {organizations.data?.items.map((organization) => (
          <li key={organization.id}>
            <Link
              to="/organizations/$organizationId"
              params={{ organizationId: organization.id }}
              className="text-primary hover:underline"
            >
              {organization.name}
            </Link>
          </li>
        ))}
      </ul>
    </EditableSection>
  )
}
