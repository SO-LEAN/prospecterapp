import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'

/** How long the message at the bottom of the screen lets the member undo the gesture it announces. */
export const UNDO_TOAST_DURATION_MS = 6000

/**
 * Tells that a gesture just succeeded, with « Annuler » when it can be undone. Escape and the cross close the message
 * without undoing anything (`Toaster`).
 */
export function useUndoToast() {
  const { t } = useTranslation()

  return (told: string, undo?: () => void) =>
    toast(told, {
      duration: UNDO_TOAST_DURATION_MS,
      action: undo && { label: t('common.undo'), onClick: undo },
    })
}

/**
 * Carries out a gesture once its toast closes, unless the toast's « Annuler » takes it back first. `takenBack` then
 * says so.
 */
export function useUndoable() {
  const showTheUndoToast = useUndoToast()

  return (told: string, gesture: () => void, takenBack?: () => void) => {
    const pending = setTimeout(gesture, UNDO_TOAST_DURATION_MS)
    showTheUndoToast(told, () => {
      clearTimeout(pending)
      takenBack?.()
    })
  }
}
