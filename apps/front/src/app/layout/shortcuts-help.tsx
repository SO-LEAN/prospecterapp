import { Fragment, useId } from 'react'
import { useTranslation } from 'react-i18next'
import { type KeyShortcut, useShortcutsOnThePage } from '@/shared/hooks/use-shortcuts'
import { fr } from '@/shared/i18n/fr'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/shared/ui/dialog'
import { Kbd } from '@/shared/ui/kbd'
import { GLOBAL_SHORTCUTS } from './global-shortcuts'

type Props = { open: boolean; onOpenChange: (open: boolean) => void }

/** The help on « ? »: the shell's shortcuts, then the keys that the page's components read now. */
export function ShortcutsHelp({ open, onOpenChange }: Props) {
  const { t } = useTranslation()
  const ofThePage = useShortcutsOnThePage()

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
                  <Kbd aria-hidden={false}>{isNamed(key) ? t(`shortcuts.keys.${key}`) : key}</Kbd>
                </Fragment>
              ))}
            </span>
          </li>
        ))}
      </ul>
    </section>
  )
}

/** A key the help shows by a symbol or a word rather than by its name, such as ↓ for ArrowDown. */
const isNamed = (key: string): key is keyof (typeof fr)['shortcuts']['keys'] =>
  Object.hasOwn(fr.shortcuts.keys, key)
