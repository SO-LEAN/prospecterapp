import { Link, useRouter, useRouterState } from '@tanstack/react-router'
import { ChevronLeft, ChevronRight } from 'lucide-react'
import { createContext, type MouseEvent, type ReactNode, use, useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { MAIN_ENTRIES } from './navigation'

type Section = { to: string; label: (typeof MAIN_ENTRIES)[number]['label'] | 'nav.settings' }

const SECTIONS: Section[] = [...MAIN_ENTRIES, { to: '/settings', label: 'nav.settings' }]

const NameOfThePageShown = createContext<string | undefined>(undefined)
const NameThePageShown = createContext<(name: string | undefined) => void>(() => {})

/** Holds the name the page shown gives itself, for the breadcrumb around it. */
export function PageNames({ children }: { children: ReactNode }) {
  const [name, setName] = useState<string>()

  return (
    <NameThePageShown value={setName}>
      <NameOfThePageShown value={name}>{children}</NameOfThePageShown>
    </NameThePageShown>
  )
}

/** The page shown names itself in the breadcrumb, after its section, as long as it shows. */
export function useNameInTheBreadcrumb(name: string) {
  const nameThePageShown = use(NameThePageShown)
  useEffect(() => {
    nameThePageShown(name)
    return () => nameThePageShown(undefined)
  }, [nameThePageShown, name])
}

/**
 * Where the page shown sits: its section, a link back to it from a page inside it, then the page's own name when it
 * gives one. The sidebar already names my account, so the breadcrumb starts at the section. On a phone, it keeps only
 * the link back to the section, « ‹ Organisations »: the page's header already names the page.
 */
export function Breadcrumb() {
  const { t } = useTranslation()
  const pageName = use(NameOfThePageShown)
  const pathname = useRouterState({ select: (state) => state.location.pathname })
  const section = sectionOf(pathname)
  const backToTheSection = useBackToTheSection()

  return (
    <nav aria-label={t('nav.breadcrumb')} className="flex min-w-0 items-center gap-1.5 text-sm">
      {section &&
        (pathname === section.to ? (
          <span aria-current="page" className="hidden truncate font-medium sm:block">
            {t(section.label)}
          </span>
        ) : (
          <Link
            to={section.to}
            activeOptions={{ exact: true }}
            onClick={backToTheSection(section.to)}
            className="flex shrink-0 items-center gap-0.5 text-muted-foreground hover:text-foreground"
          >
            <ChevronLeft aria-hidden className="size-4 sm:hidden" />
            {t(section.label)}
          </Link>
        ))}
      {pageName && (
        <>
          <ChevronRight aria-hidden className="hidden size-3.5 shrink-0 text-muted-foreground sm:block" />
          <span aria-current="page" className="hidden truncate font-medium sm:block">
            {pageName}
          </span>
        </>
      )}
    </nav>
  )
}

/**
 * A click on a section's link goes back in the tab's history when the page before is that section, so that it finds its
 * search again, as the browser's back button does. Otherwise, the link opens the section.
 */
function useBackToTheSection() {
  const router = useRouter()
  const pathBefore = usePathOfTheEntryBefore()

  return (sectionPath: string) => (event: MouseEvent) => {
    if (isAPlainClick(event) && pathBefore() === sectionPath) {
      event.preventDefault()
      router.history.back()
    }
  }
}

/** The path of the tab's history entry before the one shown, when the app showed it. A reload forgets them. */
function usePathOfTheEntryBefore() {
  const location = useRouterState({ select: (state) => state.location })
  const pathsByEntry = useRef(new Map<number, string>())
  useEffect(() => {
    pathsByEntry.current.set(location.state.__TSR_index, location.pathname)
  }, [location])

  return () => pathsByEntry.current.get(location.state.__TSR_index - 1)
}

/** A click that opens no new tab nor window: the browser keeps the others. */
function isAPlainClick(event: MouseEvent) {
  return !(event.ctrlKey || event.metaKey || event.shiftKey || event.altKey)
}

function sectionOf(pathname: string): Section | undefined {
  return SECTIONS.find(({ to }) =>
    to === '/' ? pathname === to : pathname === to || pathname.startsWith(`${to}/`),
  )
}
