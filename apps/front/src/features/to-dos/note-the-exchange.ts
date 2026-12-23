import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import type { ToDo } from './queries'

/** The proposal keeps the timeline complete, for instance with the email the to-do led to. */
export function useLogTheExchangeProposal() {
  const { t } = useTranslation()
  const [accepted, setAccepted] = useState<ToDo | null>(null)

  const propose = (toDo: ToDo) => {
    toast(t('toDos.noteTheExchange'), {
      description: toDo.text,
      action: { label: t('toDos.noteTheExchangeAction'), onClick: () => setAccepted(toDo) },
    })
  }

  return { accepted, propose, close: () => setAccepted(null) }
}
