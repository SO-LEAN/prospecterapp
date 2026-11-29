import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { GestureOnTheResult } from '@/app/gestures/gesture-on-the-result'
import type { Chosen } from '@/features/exchanges/components/with-the-chosen'
import { InterlocutorSearch } from '@/features/organizations/components/interlocutor-search'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/shared/ui/dialog'

type Props = { open: boolean; onClose: () => void }

/**
 * A to-do noted away from any card: the member first chooses the contact or the organization with the search, then
 * writes the to-do as on that card.
 */
export function ToDoWithSomeone({ open, onClose }: Props) {
  const { t } = useTranslation()
  const [chosen, setChosen] = useState<Chosen | null>(null)
  const choose = (someone: Chosen) => {
    onClose()
    setChosen(someone)
  }

  return (
    <>
      <Dialog open={open} onOpenChange={(opened) => !opened && onClose()}>
        <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-lg">
          <DialogHeader>
            <DialogTitle>{t('toDos.new')}</DialogTitle>
            <DialogDescription>{t('exchanges.withSomeone')}</DialogDescription>
          </DialogHeader>
          <InterlocutorSearch onChoose={choose} />
        </DialogContent>
      </Dialog>
      <GestureOnTheResult started={chosen && { gesture: 'toDo', chosen }} onClose={() => setChosen(null)} />
    </>
  )
}
