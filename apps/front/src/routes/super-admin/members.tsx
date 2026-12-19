import { createFileRoute } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { TakeAMembersPlaceForm } from '@/features/impersonation/components/take-a-members-place-form'
import { PageHeader } from '@/shared/ui/page-header'

/** Where the super administrator finds a member by their login email, to take their place (ADR 0262). */
export const Route = createFileRoute('/super-admin/members')({
  component: MembersPage,
})

function MembersPage() {
  const { t } = useTranslation()

  return (
    <div className="space-y-6">
      <PageHeader
        title={t('superAdministrator.members.title')}
        description={t('superAdministrator.members.description')}
      />
      <TakeAMembersPlaceForm />
    </div>
  )
}
