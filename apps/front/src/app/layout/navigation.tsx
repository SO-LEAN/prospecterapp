import { useQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import {
  Building2,
  CalendarDays,
  Columns3,
  History,
  House,
  type LucideIcon,
  Megaphone,
  PanelLeftClose,
  PanelLeftOpen,
  Search,
  SlidersHorizontal,
  UsersRound,
} from 'lucide-react'
import type { ComponentType, ReactElement } from 'react'
import { useTranslation } from 'react-i18next'
import type { Account } from '@/features/account/mutations'
import { accountQuery } from '@/features/account/queries'
import { ToProcessCount } from '@/features/exchanges/to-process/components/to-process-count'
import { PlatformMark } from '@/features/platforms/components/platform-mark'
import { platformNameOf } from '@/features/platforms/known-platforms'
import { myPlatformsQuery } from '@/features/platforms/queries'
import { cn } from '@/shared/lib/utils'
import { usePreferences } from '@/shared/stores/preferences'
import { Kbd } from '@/shared/ui/kbd'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/shared/ui/tooltip'
import { MyAccountLogo } from './my-account-logo'
import { UserMenu } from './user-menu'

type Item = {
  to: '/' | '/organizations' | '/pipeline' | '/pipeline/history' | '/contacts' | '/calendar' | '/campaigns'
  label:
    | 'nav.today'
    | 'nav.organizations'
    | 'nav.pipeline'
    | 'nav.opportunityHistory'
    | 'nav.contacts'
    | 'nav.calendar'
    | 'nav.campaigns'
  icon: LucideIcon
  exact?: boolean
  /** What waits for me there, as a badge beside the link. It shows nothing when nothing waits. */
  badge?: ComponentType<{ className?: string }>
  /** The section's link on my account. The entry shows only while my account carries it: the API says what I may reach. */
  link: keyof Account['_links']
}

export const MAIN_ENTRIES: Item[] = [
  { to: '/', label: 'nav.today', icon: House, exact: true, badge: ToProcessCount, link: 'dashboard' },
  { to: '/organizations', label: 'nav.organizations', icon: Building2, link: 'organizations' },
  { to: '/pipeline', label: 'nav.pipeline', icon: Columns3, exact: true, link: 'pipeline' },
  { to: '/pipeline/history', label: 'nav.opportunityHistory', icon: History, link: 'pipeline' },
  { to: '/contacts', label: 'nav.contacts', icon: UsersRound, link: 'contacts' },
  { to: '/calendar', label: 'nav.calendar', icon: CalendarDays, link: 'calendar' },
  { to: '/campaigns', label: 'nav.campaigns', icon: Megaphone, link: 'campaigns' },
]

/** Whether my account reaches an entry: it carries the entry's link, when the entry has one. */
export function reaches(account: Account | undefined, { link }: { link?: keyof Account['_links'] }) {
  return !link || account?._links[link] !== undefined
}

/** An entry of the ink sidebar. The gold mark at its left says the page is the one shown. */
const ENTRY = cn(
  'group relative flex h-9 items-center gap-3 rounded-lg px-2.5 font-medium text-sidebar-muted-foreground text-sm transition-colors',
  'hover:bg-sidebar-accent hover:text-sidebar-accent-foreground',
  'data-[status=active]:bg-sidebar-accent data-[status=active]:text-sidebar-foreground',
  'before:absolute before:top-2 before:bottom-2 before:-left-3 before:w-[3px] before:rounded-r-full before:bg-gold before:opacity-0 data-[status=active]:before:opacity-100',
)

type Props = { collapsed?: boolean; onNavigate?: () => void; onSearch: () => void }

/**
 * My account, the palette's entry, the main links, then the settings and my avatar: the desktop sidebar and the
 * mobile sheet.
 */
export function Navigation({ collapsed = false, onNavigate, onSearch }: Props) {
  const { t } = useTranslation()
  const toggleSidebar = usePreferences((state) => state.toggleSidebar)
  const account = useQuery(accountQuery())
  const reachable = MAIN_ENTRIES.filter((item) => reaches(account.data, item))

  return (
    <div className="flex h-full flex-col gap-6 p-3 text-sidebar-foreground">
      <div className={cn('flex min-h-10 items-center gap-3 px-1.5 py-1', collapsed && 'justify-center px-0')}>
        {account.data && <MyAccount account={account.data} collapsed={collapsed} onNavigate={onNavigate} />}
      </div>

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
        {reachable.map(({ to, label, icon: Icon, exact, badge: Badge }) => (
          <Explained key={to} collapsed={collapsed} label={t(label)}>
            <Link
              to={to}
              onClick={onNavigate}
              activeOptions={{ exact }}
              className={cn(ENTRY, collapsed && 'justify-center px-0')}
            >
              <Icon className="size-[18px] shrink-0 group-data-[status=active]:text-gold" aria-hidden />
              {collapsed ? <span className="sr-only">{t(label)}</span> : t(label)}
              {Badge && (
                <Badge className={cn(collapsed && 'absolute -top-1 -right-1 h-4 min-w-4 px-1 text-[10px]')} />
              )}
            </Link>
          </Explained>
        ))}
      </nav>

      <MyPlatforms collapsed={collapsed} />

      <div className="flex flex-col gap-1">
        <Explained collapsed={collapsed} label={t('nav.settings')}>
          <Link to="/settings" onClick={onNavigate} className={cn(ENTRY, collapsed && 'justify-center px-0')}>
            <SlidersHorizontal
              className="size-[18px] shrink-0 group-data-[status=active]:text-gold"
              aria-hidden
            />
            <span className={cn(collapsed && 'sr-only')}>{t('nav.settings')}</span>
          </Link>
        </Explained>
        <UserMenu collapsed={collapsed} />
        {!onNavigate && (
          <button
            type="button"
            onClick={toggleSidebar}
            className={cn(ENTRY, 'font-normal', collapsed && 'justify-center px-0')}
          >
            {collapsed ? (
              <PanelLeftOpen className="size-[18px]" aria-hidden />
            ) : (
              <PanelLeftClose className="size-[18px]" aria-hidden />
            )}
            <span className={cn(collapsed && 'sr-only')}>{collapsed ? t('nav.unfold') : t('nav.fold')}</span>
          </button>
        )}
      </div>
    </div>
  )
}

/** The folded sidebar is 64 px wide, so 40 px fit inside its padding. A wide logo narrows to that width. */
const FOLDED_LOGO_WIDTH = 'max-w-10'

/**
 * My account at the sidebar's top. It anchors the account's space: its logo, which leads to « Aujourd’hui », then its
 * name.
 */
function MyAccount({
  account,
  collapsed,
  onNavigate,
}: {
  account: Account
  collapsed: boolean
  onNavigate?: () => void
}) {
  const name = account.organization.legalIdentity.corporateName ?? ''

  return (
    <>
      <Link to="/" onClick={onNavigate} aria-label={name}>
        <MyAccountLogo account={account} className={cn(collapsed && FOLDED_LOGO_WIDTH)} />
      </Link>
      {!collapsed && <p className="min-w-0 truncate font-semibold text-[15px] tracking-tight">{name}</p>}
    </>
  )
}

/** My prospecting platforms, each opening in a new tab. A member without any sees nothing, nor when they fail to load. */
function MyPlatforms({ collapsed }: { collapsed: boolean }) {
  const { t } = useTranslation()
  const { data } = useQuery({ ...myPlatformsQuery(), retry: false })
  const platforms = data?.platforms ?? []

  if (platforms.length === 0) return null

  return (
    <nav aria-label={t('nav.platforms')} className="flex flex-col gap-1">
      {!collapsed && (
        <p className="px-2.5 font-medium text-sidebar-muted-foreground text-xs uppercase tracking-wide">
          {t('nav.platforms')}
        </p>
      )}
      {platforms.map(({ address, host }) => {
        const name = platformNameOf(host)

        return (
          <Explained key={address} collapsed={collapsed} label={name}>
            <a
              href={address}
              target="_blank"
              rel="noopener noreferrer"
              className={cn(ENTRY, 'font-normal', collapsed && 'justify-center px-0')}
            >
              <PlatformMark host={host} />
              <span className={cn('min-w-0 truncate', collapsed && 'sr-only')}>{name}</span>
            </a>
          </Explained>
        )
      })}
    </nav>
  )
}

/** A folded entry shows its icon only: a tooltip names it. */
function Explained({
  collapsed,
  label,
  children,
}: {
  collapsed: boolean
  label: string
  children: ReactElement
}) {
  if (!collapsed) return children

  return (
    <Tooltip>
      <TooltipTrigger asChild>{children}</TooltipTrigger>
      <TooltipContent side="right">{label}</TooltipContent>
    </Tooltip>
  )
}
