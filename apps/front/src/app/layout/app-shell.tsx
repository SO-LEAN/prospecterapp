import { Menu } from 'lucide-react'
import { type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'
import { usePreferences } from '@/shared/stores/preferences'
import { Button } from '@/shared/ui/button'
import { Sheet, SheetContent, SheetTitle, SheetTrigger } from '@/shared/ui/sheet'
import { BrandMark } from './brand'
import { CommandPalette } from './command-palette'
import { Navigation } from './navigation'
import { NewMenu } from './new-menu'
import { TabBar } from './tab-bar'

export function AppShell({ children }: { children: ReactNode }) {
  const { t } = useTranslation()
  const collapsed = usePreferences((state) => state.sidebarCollapsed)
  const [mobileOpen, setMobileOpen] = useState(false)
  const [paletteOpen, setPaletteOpen] = useState(false)

  return (
    <div className="flex min-h-dvh pr-[env(safe-area-inset-right)] pl-[env(safe-area-inset-left)]">
      <aside
        className={cn(
          'sticky top-0 hidden h-dvh shrink-0 border-sidebar-border border-r bg-sidebar transition-[width] duration-200 md:block',
        )}
      >
        <Navigation collapsed={collapsed} onSearch={() => setPaletteOpen(true)} />
      </aside>

      <div className="flex min-w-0 flex-1 flex-col">
          <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
            <SheetTrigger asChild>
              <Button variant="ghost" size="icon" className="md:hidden" aria-label={t('nav.expand')}>
                <Menu />
              </Button>
            </SheetTrigger>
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
          <BrandMark className="size-7 md:hidden" />
          <div className="ml-auto hidden items-center gap-3 md:flex">
            <NewMenu />
          </div>
        </header>

        <main className="mx-auto w-full max-w-6xl flex-1 px-4 pt-8 pb-[calc(var(--tab-bar,0px)+--spacing(8))] md:px-8">
          {children}
        </main>
      </div>
      <TabBar />
      <CommandPalette open={paletteOpen} onOpenChange={setPaletteOpen} />
    </div>
  )
}
