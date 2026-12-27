import { useQuery } from '@tanstack/react-query'
import { Menu } from 'lucide-react'
import { type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { accountQuery } from '@/features/account/queries'
import { ImpersonationBanner } from '@/features/impersonation/components/impersonation-banner'
import { useImpersonation } from '@/shared/auth/impersonation'
import { formatDayAndWeek } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { usePreferences } from '@/shared/stores/preferences'
import { Button } from '@/shared/ui/button'
import { Sheet, SheetContent, SheetTitle, SheetTrigger } from '@/shared/ui/sheet'
import { Breadcrumb } from './breadcrumb'
import { CommandPalette } from './command-palette'
import { useGlobalShortcuts } from './global-shortcuts'
import { MyAccountLogo } from './my-account-logo'
import { Navigation } from './navigation'
import { NewMenu } from './new-menu'
import { ShortcutsHelp } from './shortcuts-help'
import { SuperAdministratorModeButton } from './super-administrator-shell'
import { TabBar } from './tab-bar'

export function AppShell({ children }: { children: ReactNode }) {
  const { t } = useTranslation()
  const collapsed = usePreferences((state) => state.sidebarCollapsed)
  const [mobileOpen, setMobileOpen] = useState(false)
  const [paletteOpen, setPaletteOpen] = useState(false)
  const [newOpen, setNewOpen] = useState(false)
  const [helpOpen, setHelpOpen] = useState(false)
  useGlobalShortcuts({ onNew: () => setNewOpen(true), onHelp: () => setHelpOpen(true) })
  const inAMembersPlace = useImpersonation((state) => state.member !== null)

  return (
    <>
      <ImpersonationBanner />
      <div
        className={cn(
          'flex min-h-[calc(100dvh-var(--impersonation-banner))] pr-[env(safe-area-inset-right)] pl-[env(safe-area-inset-left)]',
          inAMembersPlace ? '[--impersonation-banner:--spacing(11)]' : '[--impersonation-banner:0px]',
        )}
      >
        <aside
          className={cn(
            'sticky top-(--impersonation-banner) hidden h-[calc(100dvh-var(--impersonation-banner))] shrink-0 border-sidebar-border border-r bg-sidebar transition-[width] duration-200 md:block',
            collapsed ? 'w-16' : 'w-58',
          )}
        >
          <Navigation collapsed={collapsed} onSearch={() => setPaletteOpen(true)} />
        </aside>

        <div className="flex min-w-0 flex-1 flex-col">
          <header className="sticky top-(--impersonation-banner) z-30 flex h-13 items-center gap-3 border-b bg-background/80 px-4 backdrop-blur supports-[backdrop-filter]:bg-background/60 md:px-8">
            <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
              <SheetTrigger asChild>
                <Button variant="ghost" size="icon" className="md:hidden" aria-label={t('nav.expand')}>
                  <Menu />
                </Button>
              </SheetTrigger>
              <SheetContent side="left" className="w-72 border-sidebar-border bg-sidebar p-0">
                <SheetTitle className="sr-only">{t('nav.mainNavigation')}</SheetTitle>
                <Navigation
                  onNavigate={() => setMobileOpen(false)}
                  onSearch={() => {
                    setMobileOpen(false)
                    setPaletteOpen(true)
                  }}
                />
              </SheetContent>
            </Sheet>
            <MyAccountLogoOnAPhone />
            <div className="flex min-w-0 items-center gap-3">
              <Breadcrumb />
              <span className="hidden shrink-0 rounded-full border bg-card px-2.5 py-0.5 text-muted-foreground text-xs tabular-nums sm:inline">
                {formatDayAndWeek(new Date())}
              </span>
            </div>
            <div className="ml-auto hidden items-center gap-3 md:flex">
              <SuperAdministratorModeButton />
              <NewMenu open={newOpen} onOpenChange={setNewOpen} />
            </div>
          </header>

          <main className="w-full flex-1 px-4 pt-8 pb-[calc(var(--tab-bar,0px)+--spacing(8))] md:px-8">
            <div className="mx-auto w-full max-w-400">{children}</div>
          </main>
        </div>
        <TabBar />
        <CommandPalette open={paletteOpen} onOpenChange={setPaletteOpen} />
        <ShortcutsHelp open={helpOpen} onOpenChange={setHelpOpen} />
      </div>
    </>
  )
}

/** On a phone, the top bar shows my account's logo: the sidebar that names it is folded into the menu. */
function MyAccountLogoOnAPhone() {
  const account = useQuery(accountQuery())
  if (!account.data) return null

  return <MyAccountLogo account={account.data} className="md:hidden" />
}
