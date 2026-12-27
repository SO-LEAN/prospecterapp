import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useTickOffToDo, useUntickToDo } from './mutations'
import type { ToDo } from './queries'

type Toggled = Pick<ToDo, 'id' | 'text' | 'doneAt' | '_links'>

type Options<Item> = {
  onTickedOff?: (toDo: Item) => void
  undoable?: boolean
}

/**
 * It shows the click at once, until the lists, read again, show the new state, or until a refusal brings back the
 * former one.
 */
export function useToggle<Item extends Toggled>(toDo: Item, { onTickedOff, undoable }: Options<Item> = {}) {
  const { t } = useTranslation()
  const tickOff = useTickOffToDo({ undoable, onTickedOff: onTickedOff && (() => onTickedOff(toDo)) })
  const untick = useUntickToDo()
  const [clicked, setClicked] = useState<boolean | null>(null)
  const done = Boolean(toDo.doneAt)

  const onToggle = () => {
    setClicked(!done)
    const shownAsItIs = { onSettled: () => setClicked(null) }

    if (done) {
      untick.mutate({ link: toDo._links.untick }, shownAsItIs)
      return
    }
    tickOff.mutate({ link: toDo._links.tickOff }, shownAsItIs)
  }

  return {
    checked: clicked ?? done,
    disabled: !(done ? toDo._links.untick : toDo._links.tickOff) || tickOff.isPending || untick.isPending,
    'aria-label': t(done ? 'toDos.untick' : 'toDos.tickOff', { text: toDo.text }),
    onChange: onToggle,
  }
}
