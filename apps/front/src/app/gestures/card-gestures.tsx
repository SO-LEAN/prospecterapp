import { CalendarPlus, CircleCheck, Pencil } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import {
  isTyping,
  type KeyShortcut,
  overThePage,
  useKeysReadBy,
  useShortcutsShown,
} from '@/shared/hooks/use-shortcuts'
import { Button } from '@/shared/ui/button'
import { Kbd } from '@/shared/ui/kbd'
import type { Offered, ResultGesture } from './gesture-on-the-result'

const GESTURES = [
  { gesture: 'note', label: 'cardGestures.note', icon: Pencil, key: 'L' },
  { gesture: 'plan', label: 'cardGestures.plan', icon: CalendarPlus, key: 'P' },
  { gesture: 'toDo', label: 'cardGestures.toDo', icon: CircleCheck, key: 'A' },
] as const

export const CARD_GESTURES_SHORTCUTS: readonly KeyShortcut[] = GESTURES.map(({ gesture, key }) => ({
  keys: [key],
  does: gesture,
}))

function gestureOf(event: KeyboardEvent): ResultGesture | undefined {
  if (event.altKey || event.ctrlKey || event.metaKey || isTyping(event.target) || overThePage(event.target))
    return undefined
  return GESTURES.find(({ key }) => key === event.key.toUpperCase())?.gesture
}

type Props = {
  offered: Offered
  onStart: (gesture: ResultGesture) => void
}

/**
 * A key does nothing when the card does not offer its gesture.
 */
export function CardGestures({ offered, onStart }: Props) {
  useKeysReadBy(gestureOf, (gesture) => {
    if (offered[gesture]) onStart(gesture)
  })
  useShortcutsShown(CARD_GESTURES_SHORTCUTS)

  return <GestureButtons offered={offered} onStart={onStart} />
}

/** They read no key. */
export function GestureButtons({ offered, onStart }: Props) {
  const { t } = useTranslation()

  return GESTURES.filter(({ gesture }) => offered[gesture]).map(({ gesture, label, icon: Icon, key }) => (
    <Button
      key={gesture}
      variant={gesture === 'note' ? 'default' : 'outline'}
      aria-keyshortcuts={key}
      onClick={() => onStart(gesture)}
    >
      <Icon aria-hidden /> {t(label)} <Kbd>{key}</Kbd>
    </Button>
  ))
}
