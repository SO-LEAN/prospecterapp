import { createFileRoute } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { SignUpReviews } from '@/features/sign-ups/components/sign-up-reviews'
import { PageHeader } from '@/shared/ui/page-header'

/** The refused sign-ups, kept apart from those to validate. */
export const Route = createFileRoute('/super-admin/sign-ups/refused')({
  component: RefusedSignUpsPage,
})

function RefusedSignUpsPage() {
  const { t } = useTranslation()

  return (
    <div className="space-y-6">
      <PageHeader
        title={t('superAdministrator.signUps.refused')}
        description={t('superAdministrator.signUps.refusedDescription')}
      />
      <SignUpReviews list="refused" />
    </div>
  )
}
