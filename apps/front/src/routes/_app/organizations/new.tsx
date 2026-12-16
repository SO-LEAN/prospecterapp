import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, useNavigate } from '@tanstack/react-router'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { accountQuery } from '@/features/account/queries'
import { AlreadyKnownOrganization } from '@/features/organizations/components/already-known'
import { StartProspectingForm } from '@/features/organizations/components/start-prospecting-form'
import { useStartProspecting } from '@/features/organizations/mutations'
import { TagsField } from '@/features/tags/components/tags-field'
import { useTagTheNewOrganization } from '@/features/tags/mutations'
import type { Link } from '@/shared/api/commands'
import { isProblem, messageOf } from '@/shared/api/problem'
import { useGoBack } from '@/shared/hooks/use-go-back'
import { PageHeader } from '@/shared/ui/page-header'

/**
 * The form opens while my account offers to start prospecting (ADR 0250), which the shell read before any page.
 * Otherwise the page says that the member may not start prospecting an organization.
 */
export const Route = createFileRoute('/_app/organizations/new')({
  component: NewOrganization,
})

function NewOrganization() {
  const { t } = useTranslation()
  const { data: account } = useSuspenseQuery(accountQuery())

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <PageHeader title={t('organizations.start.title')} />
      {account._links.startProspecting ? (
        <StartProspecting startProspecting={account._links.startProspecting} />
      ) : (
        <p className="text-muted-foreground text-sm">{t('organizations.start.mayNot')}</p>
      )}
    </div>
  )
}

/**
 * When its tags fail to be put, the organization already exists. A toast says that it was created without them, and
 * why. Its page then opens, where the member can put them again.
 */
function useSayTheOrganizationHasNoTags() {
  const { t } = useTranslation()

  return (name: string) => (failure: unknown) => {
    toast.error(t('organizations.start.createdWithoutTags', { name }), {
      description: isProblem(failure) ? messageOf(failure) : t('errors.network'),
    })
  }
}

function StartProspecting({ startProspecting }: { startProspecting: Link }) {
  const sayTheOrganizationHasNoTags = useSayTheOrganizationHasNoTags()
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
        const organization = await start.mutateAsync({ link: startProspecting, body })
        await tagTheNewOrganization(organization, tags).catch(sayTheOrganizationHasNoTags(organization.name))
        await showInsteadOfTheForm(organization.id)
      }}
    />
  )
}
