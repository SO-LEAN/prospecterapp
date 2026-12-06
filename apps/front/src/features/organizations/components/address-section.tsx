import { useTranslation } from 'react-i18next'
import type { components } from '@/shared/api/schema'
import {
  AddressFields,
  addressFields,
  addressSchema,
  toAddress,
  toAddressValues,
} from '@/shared/forms/address'
import { SectionForm } from '@/shared/forms/section-form'
import { addressLines } from '@/shared/lib/address'
import { DirectionsLink } from '@/shared/ui/directions-link'
import { EditableSection } from '@/shared/ui/editable-section'
import { EmptyValue } from '@/shared/ui/empty-value'
import { GeoMap } from '@/shared/ui/map/geo-map'
import { ExplainedUnlocatedBadge } from '@/shared/ui/unlocated-badge'
import { useRelocate } from '../mutations'
import type { Organization } from '../queries'
import { ADDRESS_SECTION } from '../sections'

type Location = components['schemas']['LocationResource']

/** `start`: where the routes to the organization start. It is my organization's place when it is known. */
export function AddressSection({
  organization,
  start,
}: {
  organization: Organization
  start?: Location | null
}) {
  const { t } = useTranslation()
  const relocate = useRelocate()
  const { address, location } = organization
  const lines = addressLines(address)

  return (
    <EditableSection
      id={ADDRESS_SECTION}
      title={t('organizations.sections.address')}
      editable={Boolean(organization._links.relocate)}
      editor={(close) => (
        <SectionForm
          schema={addressSchema}
          defaultValues={toAddressValues(address)}
          fields={addressFields}
          revision={organization.revision}
          save={(values, revision) =>
            relocate.mutateAsync({
              link: organization._links.relocate,
              params: { query: { revision } },
              body: toAddress(values),
            })
          }
          onDone={close}
        >
          {(form) => <AddressFields form={form} />}
        </SectionForm>
      )}
    >
      {lines.length > 0 ? (
        <div className="space-y-4">
          <div className="flex flex-wrap items-start justify-between gap-2">
            <address className="not-italic">
              {lines.map((line) => (
                <div key={line}>{line}</div>
              ))}
            </address>
            {!location && <ExplainedUnlocatedBadge />}
          </div>
          <TheMapOf organization={organization} start={start} />
        </div>
      ) : (
        <p>
          <EmptyValue invitation={t('fields.invitations.address')} />
        </p>
      )}
    </EditableSection>
  )
}

function TheMapOf({ organization, start }: { organization: Organization; start?: Location | null }) {
  const { t } = useTranslation()
  const { location } = organization

  if (!location) {
    return (
      <p className="grid h-40 place-items-center rounded-xl border border-dashed text-muted-foreground">
        {t('organizations.address.noLocation')}
      </p>
    )
  }

  return (
    <>
      <GeoMap
        className="h-72"
        markers={[
          {
            id: organization.id,
            ...location,
            label: organization.name,
            imageUrl: organization.logo?.smallUrl,
          },
        ]}
        zoom={14}
      />
      <DirectionsLink to={location} start={start} />
    </>
  )
}
