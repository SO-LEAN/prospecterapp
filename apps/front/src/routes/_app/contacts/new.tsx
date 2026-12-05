import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, useNavigate } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { accountQuery } from '@/features/account/queries'
import { AlreadyKnownContact } from '@/features/organizations/components/already-known'
import { CollectContactForm } from '@/features/organizations/components/collect-contact-form'
import { useCollectContact } from '@/features/organizations/mutations'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { useGoBack } from '@/shared/hooks/use-go-back'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

/**
 * A new contact from the contacts list. The member chooses their organization in the same form. The form opens while my
 * account offers to collect a contact (ADR 0250). Otherwise the page says that the member may not collect one.
 */
export const Route = createFileRoute('/_app/contacts/new')({
  loader: ({ context }) => ensureSharedQueryData(context.queryClient, accountQuery()),
  pendingComponent: () => <PageSkeleton rows={4} />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: NewContact,
})

function NewContact() {
  const { t } = useTranslation()
  const { data: account } = useSuspenseQuery(accountQuery())

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <PageHeader title={t('contacts.new')} />
      {account._links.collect ? (
        <Collection />
      ) : (
        <p className="text-muted-foreground text-sm">{t('contacts.mayNotCollect')}</p>
      )}
    </div>
  )
}

function Collection() {
  const navigate = useNavigate()
  const cancel = useGoBack(() => navigate({ to: '/contacts', replace: true }))
  const collect = useCollectContact()
  const showInsteadOfTheForm = (contactId: string) =>
    navigate({ to: '/contacts/$contactId', params: { contactId }, replace: true })

  return (
    <CollectContactForm
      onCancel={cancel}
      alreadyKnown={(clues) => <AlreadyKnownContact clues={clues} />}
      onSubmit={async (body) => {
        const contact = await collect.mutateAsync({ body })
        await showInsteadOfTheForm(contact.id)
      }}
    />
  )
}
