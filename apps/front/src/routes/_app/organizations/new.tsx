import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, useNavigate } from '@tanstack/react-router'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { accountQuery } from '@/features/account/queries'
import { AlreadyKnownOrganization } from '@/features/organizations/components/already-known'
import { StartProspectingForm } from '@/features/organizations/components/start-prospecting-form'
import { useStartProspecting } from '@/features/organizations/mutations'
import { TagsField } from '@/features/tags/components/tags-field'
import { useTagTheNewOrganization } from '@/features/tags/mutations'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { useGoBack } from '@/shared/hooks/use-go-back'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

/**
 * The form opens while my account offers to start prospecting (ADR 0250). Otherwise the page says that the member may
 * not start prospecting an organization.
 */
export const Route = createFileRoute('/_app/organizations/new')({
  loader: ({ context }) => ensureSharedQueryData(context.queryClient, accountQuery()),
  pendingComponent: () => <PageSkeleton rows={4} />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: NewOrganization,
})

/** A toast reports a tag refused after the organization was created. The organization's page opens anyway. */
const keepingTheOrganization = () => undefined

function NewOrganization() {
  const { t } = useTranslation()
  const { data: account } = useSuspenseQuery(accountQuery())

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <PageHeader title={t('organizations.start.title')} />
      {account._links.startProspecting ? (
        <StartProspecting />
      ) : (
        <p className="text-muted-foreground text-sm">{t('organizations.start.mayNot')}</p>
      )}
    </div>
  )
}

function StartProspecting() {
  const navigate = useNavigate()
  const cancel = useGoBack(() => navigate({ to: '/organizations', replace: true }))
  const start = useStartProspecting()
  const tagTheNewOrganization = useTagTheNewOrganization()
  const [tags, setTags] = useState<string[]>([])
  const showInsteadOfTheForm = (organizationId: string) =>
    navigate({ to: '/organizations/$organizationId', params: { organizationId }, replace: true })

  return (
    <StartProspectingForm
      onCancel={cancel}
      tags={<TagsField value={tags} onChange={setTags} />}
      alreadyKnown={(clues) => <AlreadyKnownOrganization clues={clues} />}
      onSubmit={async (body) => {
        const organization = await start.mutateAsync({ body })
        await tagTheNewOrganization(organization, tags).catch(keepingTheOrganization)
        await showInsteadOfTheForm(organization.id)
      }}
    />
  )
}
