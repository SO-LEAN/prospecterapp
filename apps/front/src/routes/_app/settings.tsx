import { createFileRoute, Outlet } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { SettingsNavigation } from '@/features/settings/components/settings-navigation'
import { PageHeader } from '@/shared/ui/page-header'

/** The member's settings, a section and an address each. */
export const Route = createFileRoute('/_app/settings')({
  component: SettingsPage,
})

function SettingsPage() {
  const { t } = useTranslation()

  return (
    <div className="space-y-8">
      <PageHeader title={t('settings.title')} description={t('settings.subtitle')} />
      <div className="grid grid-cols-1 gap-6 md:grid-cols-[12rem_minmax(0,1fr)]">
        <SettingsNavigation />
        <div className="max-w-2xl">
          <Outlet />
        </div>
      </div>
    </div>
  )
}
