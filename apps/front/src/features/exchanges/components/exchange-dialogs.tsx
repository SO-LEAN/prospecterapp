import { type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/shared/ui/dialog'

export type OpenedByThePage = { open: boolean; onClose: () => void }

type ExchangeDialogProps = {
  name: string
  openedByThePage: OpenedByThePage
  children: (close: () => void) => ReactNode
}

type NoteDialogProps = {
  name: string
  openedByThePage: OpenedByThePage
  /** Its second and third arguments retitle the window once the member chooses to plan what follows or to add a to-do. */
  children: (close: () => void, planTheFollowUp: () => void, addAToDo: () => void) => ReactNode
}

export function LogExchangeDialog({ name, openedByThePage, children }: NoteDialogProps) {
  const { t } = useTranslation()

  return (
    <ExchangeDialog
      openedByThePage={openedByThePage}
      heading={{ title: t('exchanges.note'), description: t('exchanges.noteDescription', { name }) }}
      nextSteps={{
        planning: {
          title: t('exchanges.followUp.plan'),
          description: t('exchanges.planDescription', { name }),
        },
        addingAToDo: {
          title: t('exchanges.andThen.addAToDo'),
          description: t('exchanges.andThen.toDoDescription', { name }),
        },
      }}
    >
      {children}
    </ExchangeDialog>
  )
}

type ProposedProps = { name: string; open: boolean; onClose: () => void; children: ReactNode }

export function ProposedExchangeDialog({ name, open, onClose, children }: ProposedProps) {
  const { t } = useTranslation()

  return (
    <Dialog open={open} onOpenChange={(opened) => !opened && onClose()}>
      <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>{t('exchanges.note')}</DialogTitle>
          <DialogDescription>{t('exchanges.noteDescription', { name })}</DialogDescription>
        </DialogHeader>
        {children}
      </DialogContent>
    </Dialog>
  )
}

export function PlanExchangeDialog({ name, openedByThePage, children }: ExchangeDialogProps) {
  const { t } = useTranslation()

  return (
    <ExchangeDialog
      openedByThePage={openedByThePage}
      heading={{ title: t('exchanges.plan'), description: t('exchanges.planDescription', { name }) }}
    >
      {children}
    </ExchangeDialog>
  )
}

type Heading = { title: string; description: string }

type NextStep = 'planning' | 'addingAToDo'

type DialogProps = {
  heading: Heading
  openedByThePage: OpenedByThePage
  nextSteps?: Record<NextStep, Heading>
  children: (close: () => void, planTheFollowUp: () => void, addAToDo: () => void) => ReactNode
}

function ExchangeDialog({ heading, openedByThePage, nextSteps, children }: DialogProps) {
  const [step, setStep] = useState<NextStep | null>(null)
  const { title, description } = (step && nextSteps?.[step]) ?? heading
  const close = () => {
    openedByThePage.onClose()
    setStep(null)
  }

  return (
    <Dialog open={openedByThePage.open} onOpenChange={(opened) => !opened && close()}>
      <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>{title}</DialogTitle>
          <DialogDescription>{description}</DialogDescription>
        </DialogHeader>
        {children(
          close,
          () => setStep('planning'),
          () => setStep('addingAToDo'),
        )}
      </DialogContent>
    </Dialog>
  )
}
