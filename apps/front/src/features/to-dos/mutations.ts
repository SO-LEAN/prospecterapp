import { type QueryClient, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useCommand } from '@/shared/api/commands'
import { queryKeys } from '@/shared/api/keys'
import { useUndoable, useUndoToast } from '@/shared/ui/undo-toast'
import { type ToDo, toDoKeys } from './queries'

/**
 * A to-do shows on its contact's card, on its organizations' cards, among my to-dos, in my calendar and in what I have
 * to process. Each of them is read again, and the gesture stays pending until they are. So no list shows the former
 * state once the gesture is over.
 */
const readTheListsAgain = (queryClient: QueryClient) =>
  Promise.all([
    queryClient.invalidateQueries({ queryKey: toDoKeys.ofContacts }),
    queryClient.invalidateQueries({ queryKey: toDoKeys.ofOrganizations }),
    queryClient.invalidateQueries({ queryKey: toDoKeys.mine }),
    queryClient.invalidateQueries({ queryKey: queryKeys.myCalendar }),
    queryClient.invalidateQueries({ queryKey: queryKeys.exchangesToProcess }),
  ])

export function useNoteToDo() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('noteToDo', {
    meta: { silentValidation: true },
    onSuccess: async () => {
      await readTheListsAgain(queryClient)
      toast.success(t('toDos.noted'))
    },
  })
}

export function useNoteOrganizationToDo() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('noteOrganizationToDo', {
    meta: { silentValidation: true },
    onSuccess: async () => {
      await readTheListsAgain(queryClient)
      toast.success(t('toDos.noted'))
    },
  })
}

/** A form shows the refusals of a revision it sends. A toast shows them for a revision from elsewhere, such as a to-do dropped on another day. */
export function useReviseToDo({ fromAForm = true } = {}) {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('reviseToDo', {
    meta: { silentValidation: fromAForm },
    onSuccess: async () => {
      await readTheListsAgain(queryClient)
      toast.success(t('common.saved'))
    },
  })
}

/**
 * Says that the to-do is done, by its text (« Relancer Avila : fait »). Its « Annuler » unticks it, while the to-do
 * carries the link that does it.
 */
function useTickedOffToast() {
  const { t } = useTranslation()
  const untick = useUntickToDo()
  const showTheUndoToast = useUndoToast()

  return (toDo: Pick<ToDo, 'text' | '_links'>) =>
    showTheUndoToast(
      t('toDos.tickedOff', { text: toDo.text }),
      toDo._links.untick && (() => untick.mutate({ link: toDo._links.untick })),
    )
}

type TickOffOptions = {
  undoable?: boolean
  onTickedOff?: () => void
}

/**
 * Ticks a to-do off. Where the tick takes the to-do away, it is `undoable`: its toast can take the tick back. The toast
 * and `onTickedOff` live in the mutation's options, so they outlive the line that the lists, read again, take away.
 * TanStack Query skips the callbacks given to `mutate()` once their component is gone.
 */
export function useTickOffToDo({ undoable = false, onTickedOff }: TickOffOptions = {}) {
  const queryClient = useQueryClient()
  const showTheToast = useTickedOffToast()

  return useCommand('tickOffToDo', {
    onSuccess: async (toDo) => {
      if (undoable) showTheToast(toDo)
      onTickedOff?.()
      await readTheListsAgain(queryClient)
    },
  })
}

export function useUntickToDo() {
  const queryClient = useQueryClient()

  return useCommand('untickToDo', {
    onSuccess: () => readTheListsAgain(queryClient),
  })
}

/**
 * Erases a to-do without asking, once its toast no longer lets the member take it back, or at once when the page
 * leaves. Its line leaves meanwhile, and comes back on « Annuler » or on a refusal.
 */
export function useEraseToDoOnceItsToastCloses() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()
  const undoable = useUndoable()
  const erase = useCommand('eraseToDo', { onSuccess: () => readTheListsAgain(queryClient) })

  return (toDo: Pick<ToDo, '_links'>, onLeave: () => () => void) => {
    const back = onLeave()
    undoable(
      t('toDos.erasedAtOnce'),
      (sending) => erase.mutate({ link: toDo._links.erase, ...sending }, { onError: back }),
      back,
    )
  }
}

export function useEraseToDo() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('eraseToDo', {
    onSuccess: async () => {
      await readTheListsAgain(queryClient)
      toast.success(t('toDos.erased'))
    },
  })
}
