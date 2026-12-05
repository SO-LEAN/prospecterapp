import { useQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { Building2, CalendarDays, House, type LucideIcon, Plus, UsersRound } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import type { Account } from '@/features/account/mutations'
import { accountQuery } from '@/features/account/queries'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { reaches } from './navigation'
import { CreationMenu } from './new-menu'

type Tab = {
  to: '/' | '/calendar' | '/organizations' | '/contacts'
  label: 'nav.today' | 'nav.agenda' | 'nav.organizations' | 'nav.contacts'
  icon: LucideIcon
  /** The section's link on my account. The tab shows only while my account carries it, as in the sidebar. */
  link: keyof Account['_links']
}

const BEFORE_THE_NEW_TAB: Tab[] = [
  { to: '/', label: 'nav.today', icon: House, link: 'dashboard' },
  { to: '/calendar', label: 'nav.agenda', icon: CalendarDays, link: 'calendar' },
]

const AFTER_THE_NEW_TAB: Tab[] = [
  { to: '/organizations', label: 'nav.organizations', icon: Building2, link: 'organizations' },
  { to: '/contacts', label: 'nav.contacts', icon: UsersRound, link: 'contacts' },
]

/** A tab is at least 44 px high, the smallest target a thumb hits without aiming. */
const TAB = 'flex min-h-14 flex-col items-center justify-center gap-0.5'

/**
 * At the foot of a phone's screen, under the thumb: the four pages a member uses in the field, with « + » between
 * them to create. Each page shows only while my account links its section. The remaining tabs share the width. It
 * stays inside the safe area, above the bar the phone keeps at the bottom of its screen. A wider screen has the
 * sidebar instead.
 */
export function TabBar() {
  const { t } = useTranslation()
  const account = useQuery(accountQuery())
  const reachable = (tabs: Tab[]) => tabs.filter((tab) => reaches(account.data, tab))

  return (
    <nav
      aria-label={t('nav.tabs')}
      className="fixed inset-x-0 bottom-0 z-30 grid auto-cols-fr grid-flow-col border-t bg-background/95 pr-[env(safe-area-inset-right)] pb-[env(safe-area-inset-bottom)] pl-[env(safe-area-inset-left)] backdrop-blur supports-[backdrop-filter]:bg-background/80 md:hidden"
    >
      {reachable(BEFORE_THE_NEW_TAB).map((tab) => (
        <TabLink key={tab.to} tab={tab} />
      ))}
      <div className={TAB}>
        <CreationMenu
          align="center"
          trigger={
            <Button
              variant="gold"
              size="icon-lg"
              className="size-11 rounded-full shadow-float"
              aria-label={t('nav.create')}
            >
              <Plus className="size-5" aria-hidden />
            </Button>
          }
        />
      </div>
      {reachable(AFTER_THE_NEW_TAB).map((tab) => (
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
