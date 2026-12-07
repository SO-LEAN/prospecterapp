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
    toast(
      <>
        {told}
        {undo && <UndoCountdown />}
      </>,
      {
        duration: UNDO_TOAST_DURATION_MS,
        action: undo && { label: t('common.undo'), onClick: undo },
        onAutoClose: closed,
        onDismiss: closed,
      },
    )
}

/**
 * A bar along the toast's foot that empties while « Annuler » lasts. It pauses while sonner expands the toasts, which
 * pauses them: on hover or by its hotkey. Its animation lasts `UNDO_TOAST_DURATION_MS` (`app/styles.css`). It is only
 * drawn, so a screen reader does not announce the time running out.
 */
function UndoCountdown() {
  return (
    <span
      data-countdown
      aria-hidden
      className="pointer-events-none absolute inset-x-3 bottom-1 h-0.5 origin-left animate-undo-countdown rounded-full bg-primary in-data-[expanded=true]:[animation-play-state:paused]"
    />
  )
}

/** How a gesture's command is sent. `keepalive` lets its request outlive the page the member leaves. */
export type Sending = { keepalive: boolean }

type Gesture = (sending: Sending) => void

type ToastId = string | number

const WHILE_THE_PAGE_STAYS: Sending = { keepalive: false }
const AS_THE_PAGE_LEAVES: Sending = { keepalive: true }

/** The gestures that their toast can still take back, by their toast. */
const pendingGestures = new Map<ToastId, Gesture>()

/** The page listens once, however many gestures wait: the browser adds the same listener only once. */
function awaitItsToast(toastId: ToastId, gesture: Gesture) {
  window.addEventListener('pagehide', carryOutAsThePageLeaves)
  pendingGestures.set(toastId, gesture)
}

/** Carries out the gesture its toast still holds. A gesture carried out or taken back is no longer held. */
function carryOut(toastId: ToastId, sending: Sending) {
  const gesture = pendingGestures.get(toastId)
  pendingGestures.delete(toastId)
  gesture?.(sending)
}

/**
 * A reload, a closed tab or another address takes the page and its toasts away. Each pending gesture then goes at
 * once, by a request that outlives the page. Its toast closes, so a page the browser restores offers nothing to take
 * back.
 */
function carryOutAsThePageLeaves() {
  for (const toastId of [...pendingGestures.keys()]) {
    carryOut(toastId, AS_THE_PAGE_LEAVES)
    toast.dismiss(toastId)
  }
}

/**
 * Carries out a gesture once its toast closes: by itself, by Escape or by its cross. Sonner pauses a toast the pointer
 * rests on, so the gesture waits with it. « Annuler » takes the gesture back instead, and `takenBack` then says so. The
 * toast outlives a change of page within the application, and the gesture with it. Leaving the page carries the
 * gesture out at once.
 */
export function useUndoable() {
  const showTheUndoToast = useUndoToast()

  return (told: string, gesture: Gesture, takenBack: () => void = () => {}) => {
    const toastId = showTheUndoToast(
      told,
      () => {
        pendingGestures.delete(toastId)
        takenBack()
      },
      () => carryOut(toastId, WHILE_THE_PAGE_STAYS),
    )
    awaitItsToast(toastId, gesture)
  }
}
