import { createFileRoute } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { SignUpReviews } from '@/features/sign-ups/components/sign-up-reviews'
import { PageHeader } from '@/shared/ui/page-header'

/** The sign-ups to validate, frozen ones included: the super administrator accepts, refuses or freezes each one. */
export const Route = createFileRoute('/super-admin/sign-ups/')({
  component: SignUpsToValidatePage,
})

function SignUpsToValidatePage() {
  const { t } = useTranslation()

  return (
    <div className="space-y-6">
      <PageHeader
        title={t('superAdministrator.signUps.toValidate')}
        description={t('superAdministrator.signUps.toValidateDescription')}
      />
      <SignUpReviews list="toValidate" />
    </div>
  )
}
