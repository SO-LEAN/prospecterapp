import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'

/** How long the message at the bottom of the screen lets the member undo the gesture it announces. */
export const UNDO_TOAST_DURATION_MS = 6000

/**
 * Tells that a gesture just succeeded, with « Annuler » when it can be undone. Escape and the cross close the message
 * without undoing anything (`Toaster`). `closed` hears the message close, by itself, by Escape or by its cross.
 */
export function useUndoToast() {
  const { t } = useTranslation()

  return (told: string, undo?: () => void, closed?: () => void) =>
    toast(told, {
      duration: UNDO_TOAST_DURATION_MS,
      action: undo && { label: t('common.undo'), onClick: undo },
      onAutoClose: closed,
      onDismiss: closed,
    })
}

/**
 * Carries out a gesture once its toast closes: by itself, by Escape or by its cross. Sonner pauses a toast the pointer
 * rests on, so the gesture waits with it. « Annuler » takes the gesture back instead, and `takenBack` then says so.
 */
export function useUndoable() {
  const showTheUndoToast = useUndoToast()

  return (told: string, gesture: () => void, takenBack: () => void = () => {}) =>
    showTheUndoToast(told, takenBack, gesture)
}
