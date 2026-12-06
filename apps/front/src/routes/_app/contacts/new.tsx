import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, useNavigate } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { accountQuery } from '@/features/account/queries'
import { AlreadyKnownContact } from '@/features/organizations/components/already-known'
import { CollectContactForm } from '@/features/organizations/components/collect-contact-form'
import { useCollectContact } from '@/features/organizations/mutations'
import type { Link } from '@/shared/api/commands'
import { onCards } from '@/shared/forms/form-layout'
import { useGoBack } from '@/shared/hooks/use-go-back'
import { PageHeader } from '@/shared/ui/page-header'

/**
 * A new contact from the contacts list. The member chooses their organization in the same form. The form opens while my
 * account offers to collect a contact (ADR 0250), which the shell read before any page. Otherwise the page says that the
 * member may not collect one.
 */
export const Route = createFileRoute('/_app/contacts/new')({
  component: NewContact,
})

function NewContact() {
  const { t } = useTranslation()
  const { data: account } = useSuspenseQuery(accountQuery())

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <PageHeader title={t('contacts.new')} />
      {account._links.collect ? (
        <Collection collect={account._links.collect} />
      ) : (
        <p className="text-muted-foreground text-sm">{t('contacts.mayNotCollect')}</p>
      )}
    </div>
  )
}

function Collection({ collect: collectLink }: { collect: Link }) {
  const navigate = useNavigate()
  const cancel = useGoBack(() => navigate({ to: '/contacts', replace: true }))
  const collect = useCollectContact()
  const showInsteadOfTheForm = (contactId: string) =>
    navigate({ to: '/contacts/$contactId', params: { contactId }, replace: true })

  return (
    <CollectContactForm
      layout={onCards}
      onCancel={cancel}
      alreadyKnown={(clues) => <AlreadyKnownContact clues={clues} />}
      onSubmit={async (body) => {
        const contact = await collect.mutateAsync({ link: collectLink, body })
        await showInsteadOfTheForm(contact.id)
      }}
    />
  )
}
