import { Link } from '@tanstack/react-router'
import { Building2, CalendarDays, House, type LucideIcon, Plus, UsersRound } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { CreationMenu } from './new-menu'

type Tab = {
  to: '/' | '/calendar' | '/organizations' | '/contacts'
  label: 'nav.today' | 'nav.agenda' | 'nav.organizations' | 'nav.contacts'
  icon: LucideIcon
}

const BEFORE_THE_NEW_TAB: Tab[] = [
  { to: '/', label: 'nav.today', icon: House },
  { to: '/calendar', label: 'nav.agenda', icon: CalendarDays },
]

const AFTER_THE_NEW_TAB: Tab[] = [
  { to: '/organizations', label: 'nav.organizations', icon: Building2 },
  { to: '/contacts', label: 'nav.contacts', icon: UsersRound },
]

/** A tab is at least 44 px high, the smallest target a thumb hits without aiming. */
const TAB = 'flex min-h-14 flex-col items-center justify-center gap-0.5'

/**
 * At the foot of a phone's screen, under the thumb: the four pages a member uses in the field, with « + » between
 * them to create. It stays inside the safe area, above the bar the phone keeps at the bottom of its screen. A wider
 * screen has the sidebar instead.
 */
export function TabBar() {
  const { t } = useTranslation()

  return (
    <nav
      aria-label={t('nav.tabs')}
      className="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t bg-background/95 pr-[env(safe-area-inset-right)] pb-[env(safe-area-inset-bottom)] pl-[env(safe-area-inset-left)] backdrop-blur supports-[backdrop-filter]:bg-background/80 md:hidden"
    >
      {BEFORE_THE_NEW_TAB.map((tab) => (
        <TabLink key={tab.to} tab={tab} />
      ))}
      <div className={TAB}>
        <CreationMenu
          align="center"
          trigger={(waiting) => (
            <Button
              variant="gold"
              size="icon-lg"
              className="size-11 rounded-full shadow-float"
              aria-label={t('nav.create')}
              disabled={waiting}
            >
              <Plus className="size-5" aria-hidden />
            </Button>
          )}
        />
      </div>
      {AFTER_THE_NEW_TAB.map((tab) => (
        <TabLink key={tab.to} tab={tab} />
      ))}
    </nav>
  )
}

/** The gold mark above a tab says its page is the one shown, as in the sidebar. */
function TabLink({ tab: { to, label, icon: Icon } }: { tab: Tab }) {
  const { t } = useTranslation()

  return (
    <Link
      to={to}
      className={cn(
        TAB,
        'group relative font-medium text-[11px] text-muted-foreground transition-colors',
        'data-[status=active]:text-foreground',
        'before:absolute before:top-0 before:h-[3px] before:w-8 before:rounded-b-full before:bg-gold before:opacity-0 data-[status=active]:before:opacity-100',
      )}
    >
      <Icon className="size-5 group-data-[status=active]:text-primary" aria-hidden />
      {t(label)}
    </Link>
  )
}
