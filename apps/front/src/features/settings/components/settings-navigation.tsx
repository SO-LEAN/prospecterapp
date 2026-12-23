import { Link } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'

export const SETTINGS_SECTIONS = [
  'profile',
  'organization',
  'sign-in',
  'reminders',
  'platforms',
  'team',
  'calendar',
  'booking',
  'connectors',
] as const

export function SettingsNavigation() {
  const { t } = useTranslation()

  return (
    <nav
      aria-label={t('settings.sectionsNavigation')}
      className="flex gap-1 overflow-x-auto border-b md:flex-col md:border-b-0"
    >
      {SETTINGS_SECTIONS.map((section) => (
        <Link
          key={section}
          to={`/settings/${section}`}
          className={cn(
            'whitespace-nowrap border-transparent border-b-2 px-3 py-2 font-medium text-muted-foreground text-sm transition-colors hover:text-foreground md:rounded-md md:border-b-0',
            'data-[status=active]:border-primary data-[status=active]:text-foreground md:data-[status=active]:bg-accent',
          )}
        >
          {t(`settings.sections.${section}`)}
        </Link>
      ))}
    </nav>
  )
}
