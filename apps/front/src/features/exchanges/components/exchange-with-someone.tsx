import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/shared/ui/dialog'
import { type Chosen, type InterlocutorSearch, NoteWith, PlanWith } from './with-the-chosen'

export type Gesture = 'note' | 'plan'

const TITLES = { note: 'exchanges.note', plan: 'exchanges.planAnExchange' } as const

const DESCRIPTIONS = { note: 'exchanges.noteDescription', plan: 'exchanges.planDescription' } as const

type Props = { gesture: Gesture | null; onClose: () => void; interlocutorSearch: InterlocutorSearch }

export function ExchangeWithSomeone({ gesture, onClose, interlocutorSearch }: Props) {
  const { t } = useTranslation()
  const [chosen, setChosen] = useState<Chosen | null>(null)
  const close = () => {
    setChosen(null)
    onClose()
  }

  return (
    <Dialog open={gesture !== null} onOpenChange={(open) => !open && close()}>
      <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-lg">
        <DialogHeader>
          <DialogTitle>{gesture && t(TITLES[gesture])}</DialogTitle>
          <DialogDescription>{t('exchanges.withSomeone')}</DialogDescription>
        </DialogHeader>
        {chosen === null && interlocutorSearch(setChosen)}
        {chosen && gesture && (
          <GestureWith gesture={gesture} chosen={chosen} onCancel={() => setChosen(null)} onDone={close} />
        )}
      </DialogContent>
    </Dialog>
  )
}

type WithProps = {
  opened: { gesture: Gesture; chosen: Chosen } | null
  onClose: () => void
  /** Without a trigger, the dialog would leave the focus nowhere. */
  onCloseAutoFocus?: (event: Event) => void
}

export function ExchangeWith({ opened, onClose, onCloseAutoFocus }: WithProps) {
  const { t } = useTranslation()

  return (
    <Dialog open={opened !== null} onOpenChange={(open) => !open && onClose()}>
      <DialogContent
        className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-lg"
        onCloseAutoFocus={onCloseAutoFocus}
      >
        {opened && (
          <>
            <DialogHeader>
              <DialogTitle>{t(TITLES[opened.gesture])}</DialogTitle>
              <DialogDescription>
                {t(DESCRIPTIONS[opened.gesture], { name: opened.chosen.name })}
              </DialogDescription>
            </DialogHeader>
            <GestureWith
              gesture={opened.gesture}
              chosen={opened.chosen}
              onCancel={onClose}
              onDone={onClose}
            />
          </>
        )}
      </DialogContent>
    </Dialog>
  )
}

type GestureProps = { gesture: Gesture; chosen: Chosen; onCancel: () => void; onDone: () => void }

function GestureWith({ gesture, chosen, onCancel, onDone }: GestureProps) {
  return gesture === 'note' ? (
    <NoteWith chosen={chosen} onCancel={onCancel} onNoted={onDone} />
  ) : (
    <PlanWith chosen={chosen} onCancel={onCancel} onPlanned={onDone} />
  )
}
