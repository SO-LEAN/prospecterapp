import { Link, useRouterState } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { MAIN_ENTRIES } from './navigation'

type Section = { to: string; label: (typeof MAIN_ENTRIES)[number]['label'] | 'nav.settings' }

const SECTIONS: Section[] = [...MAIN_ENTRIES, { to: '/settings', label: 'nav.settings' }]

/**
 * Where the page shown sits: its section, a link back to it from a page inside it. The sidebar already names my
 * account, so the breadcrumb starts at the section.
 */
export function Breadcrumb() {
  const { t } = useTranslation()
  const pathname = useRouterState({ select: (state) => state.location.pathname })
  const section = sectionOf(pathname)

  return (
    <nav aria-label={t('nav.breadcrumb')} className="flex min-w-0 items-center gap-1.5 text-sm">
      {section &&
        (pathname === section.to ? (
          <span aria-current="page" className="truncate font-medium">
            {t(section.label)}
          </span>
        ) : (
          <Link to={section.to} className="truncate text-muted-foreground hover:text-foreground">
            {t(section.label)}
          </Link>
        ))}
    </nav>
  )
}

function sectionOf(pathname: string): Section | undefined {
  return SECTIONS.find(({ to }) =>
    to === '/' ? pathname === to : pathname === to || pathname.startsWith(`${to}/`),
  )
}
