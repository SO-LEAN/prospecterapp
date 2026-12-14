import { useQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { ArrowLeft, ShieldCheck } from 'lucide-react'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { accountQuery } from '@/features/account/queries'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'

const ENTRIES = [
  { to: '/super-admin/sign-ups', label: 'superAdministrator.signUps.toValidate' },
  { to: '/super-admin/sign-ups/refused', label: 'superAdministrator.signUps.refused' },
] as const

/** An entry of the mode's menu. The pink mark under it says the page is the one shown. */
const ENTRY = cn(
  'relative flex h-10 items-center px-1 font-medium text-muted-foreground text-sm transition-colors hover:text-foreground',
  'data-[status=active]:text-foreground',
  'after:absolute after:right-0 after:bottom-0 after:left-0 after:h-0.5 after:rounded-full after:bg-super-administrator after:opacity-0 data-[status=active]:after:opacity-100',
)

/**
 * The super administrator's mode (ADR 0262), apart from Prospecter's shell: a pink banner, so that nobody takes it for
 * an account's screens, its own menu, and the way back to Prospecter.
 */
export function SuperAdministratorShell({ children }: { children: ReactNode }) {
  const { t } = useTranslation()

  return (
    <div className="flex min-h-dvh flex-col pr-[env(safe-area-inset-right)] pl-[env(safe-area-inset-left)]">
      <header className="sticky top-0 z-30 bg-super-administrator text-super-administrator-foreground">
        <div className="mx-auto flex h-13 w-full max-w-400 items-center gap-3 px-4 md:px-8">
          <ShieldCheck aria-hidden className="size-5 shrink-0" />
          <p className="font-semibold">{t('superAdministrator.banner')}</p>
          <Button
            asChild
            variant="outline"
            size="sm"
            className="ml-auto border-super-administrator-foreground/60 bg-transparent text-super-administrator-foreground hover:bg-super-administrator-foreground/15 hover:text-super-administrator-foreground"
          >
            <Link to="/">
              <ArrowLeft aria-hidden />
              {t('superAdministrator.back')}
            </Link>
          </Button>
        </div>
      </header>
      <nav aria-label={t('superAdministrator.menu')} className="border-b bg-background">
        <ul className="mx-auto flex w-full max-w-400 gap-6 px-4 md:px-8">
          {ENTRIES.map(({ to, label }) => (
            <li key={to}>
              <Link to={to} activeOptions={{ exact: true }} className={ENTRY}>
                {t(label)}
              </Link>
            </li>
          ))}
        </ul>
      </nav>
      <main className="w-full flex-1 px-4 pt-8 pb-8 md:px-8">
        <div className="mx-auto w-full max-w-400">{children}</div>
      </main>
    </div>
  )
}

/** The way into the mode, beside « Nouveau », shown only while my account leads me to the sign-ups. */
export function SuperAdministratorModeButton() {
  const { t } = useTranslation()
  const { data: account } = useQuery(accountQuery())
  if (!account?._links.signUps) return null

  return (
    <Button
      asChild
      size="sm"
      className="bg-super-administrator text-super-administrator-foreground hover:bg-super-administrator/90"
    >
      <Link to="/super-admin/sign-ups">
        <ShieldCheck aria-hidden />
        {t('superAdministrator.enter')}
      </Link>
    </Button>
  )
}
