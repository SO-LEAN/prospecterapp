import { useRouterState } from '@tanstack/react-router'
import { Fragment, useId } from 'react'
import { useTranslation } from 'react-i18next'
import type { KeyShortcut } from '@/shared/hooks/use-shortcuts'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/shared/ui/dialog'
import { Kbd } from '@/shared/ui/kbd'
import { SHORTCUTS_OF_THE_PAGES } from '../shortcuts'
import { GLOBAL_SHORTCUTS } from './global-shortcuts'

type Props = { open: boolean; onOpenChange: (open: boolean) => void }

/** The help on « ? »: the shell's shortcuts, then those of the page shown. */
export function ShortcutsHelp({ open, onOpenChange }: Props) {
  const { t } = useTranslation()
  const ofThePage = useShortcutsOfThePage()

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>{t('shortcuts.title')}</DialogTitle>
          <DialogDescription>{t('shortcuts.description')}</DialogDescription>
        </DialogHeader>
        <Shortcuts heading={t('shortcuts.everywhere')} shortcuts={GLOBAL_SHORTCUTS} />
        {ofThePage.length > 0 && <Shortcuts heading={t('shortcuts.onThisPage')} shortcuts={ofThePage} />}
      </DialogContent>
    </Dialog>
  )
}

/** The shortcuts of the deepest route shown, if it has any. */
function useShortcutsOfThePage(): readonly KeyShortcut[] {
  const routeId = useRouterState({ select: (state) => state.matches.at(-1)?.routeId })
  return (routeId && SHORTCUTS_OF_THE_PAGES[routeId]) || []
}

function Shortcuts({ heading, shortcuts }: { heading: string; shortcuts: readonly KeyShortcut[] }) {
  const { t } = useTranslation()
  const headingId = useId()

  return (
    <section className="space-y-2">
      <h3 id={headingId} className="text-label text-muted-foreground uppercase">
        {heading}
      </h3>
      <ul aria-labelledby={headingId} className="space-y-1.5 text-sm">
        {shortcuts.map(({ keys, does }) => (
          <li key={keys.join(' ')} className="flex items-center justify-between gap-4">
            {t(`shortcuts.does.${does}`)}{' '}
            <span className="flex shrink-0 items-center gap-1 text-muted-foreground">
              {keys.map((key, index) => (
                <Fragment key={key}>
                  {index > 0 && <span> {t('shortcuts.followedBy')} </span>}
                  <Kbd aria-hidden={false}>{key}</Kbd>
                </Fragment>
              ))}
            </span>
          </li>
        ))}
      </ul>
    </section>
  )
}
