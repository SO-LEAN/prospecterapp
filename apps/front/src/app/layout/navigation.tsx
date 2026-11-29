import { useQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import {
  Building2,
  CalendarDays,
  House,
  type LucideIcon,
  Megaphone,
  PanelLeftClose,
  PanelLeftOpen,
  Search,
  UsersRound,
} from 'lucide-react'
import { useTranslation } from 'react-i18next'
import type { Account } from '@/features/account/mutations'
import { accountQuery } from '@/features/account/queries'
import { ToProcessCount } from '@/features/exchanges/to-process/components/to-process-count'
import { cn } from '@/shared/lib/utils'
import { usePreferences } from '@/shared/stores/preferences'
import { Kbd } from '@/shared/ui/kbd'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/shared/ui/tooltip'
import { BrandMark } from './brand'

type Item = {
  label: 'nav.today' | 'nav.organizations' | 'nav.contacts' | 'nav.calendar' | 'nav.campaigns'
  icon: LucideIcon
  exact?: boolean
  count?: ComponentType<{ className?: string }>
  /** Shown only when my account carries this link. The API says what I may reach. */
  link?: keyof Account['_links']
}

  { to: '/', label: 'nav.today', icon: House, exact: true, count: ToProcessCount },
  { to: '/calendar', label: 'nav.calendar', icon: CalendarDays },
]

/** Whether my account reaches an entry: it carries the entry's link, when the entry has one. */
export function reaches(account: Account | undefined, { link }: { link?: keyof Account['_links'] }) {
  return !link || account?._links[link] !== undefined
}

type Props = { collapsed?: boolean; onNavigate?: () => void; onSearch: () => void }

/**
 * Brand, my account, the palette's entry, the main links, then the settings and my avatar: the desktop sidebar and the
 * mobile sheet.
 */
export function Navigation({ collapsed = false, onNavigate, onSearch }: Props) {
  const { t } = useTranslation()
  const toggleSidebar = usePreferences((state) => state.toggleSidebar)
  const account = useQuery(accountQuery())
  const reachable = MAIN_ENTRIES.filter((item) => reaches(account.data, item))

  return (

      <Explained collapsed={collapsed} label={t('palette.title')}>
        <button
          type="button"
          onClick={onSearch}
          aria-keyshortcuts="Meta+K Control+K"
          className={cn(
            ENTRY,
            'gap-2 border border-sidebar-border font-normal',
            collapsed && 'justify-center px-0',
          )}
        >
          <Search className="size-[18px] shrink-0" aria-hidden />
          <span className={cn('min-w-0 flex-1 truncate text-left', collapsed && 'sr-only')}>
            {t('palette.title')}
          </span>
          {!collapsed && <Kbd className="shrink-0">{t('palette.shortcut')}</Kbd>}
        </button>
      </Explained>

      <nav aria-label={t('nav.mainNavigation')} className="flex flex-1 flex-col gap-1">
            <Link
              to={to}
              onClick={onNavigate}
              activeOptions={{ exact }}
            >
              {collapsed ? <span className="sr-only">{t(label)}</span> : t(label)}
              {Count && (
                <Count className={cn(collapsed && 'absolute -top-1 -right-1 h-4 min-w-4 px-1 text-[10px]')} />
              )}
            </Link>
      </nav>

    </div>
  )
}
