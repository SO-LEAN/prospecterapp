import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'

export const UNDO_TOAST_DURATION_MS = 6000

/** `closed` hears the message close, by itself, by Escape or by its cross. */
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
 * It pauses while sonner expands the toasts, which pauses them. Its animation lasts `UNDO_TOAST_DURATION_MS`
 * (`app/styles.css`). It is only drawn, so that a screen reader does not announce the time running out.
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

/** `keepalive` lets the request outlive the page the member leaves. */
export type Sending = { keepalive: boolean }

type Gesture = (sending: Sending) => void

type ToastId = string | number

const WHILE_THE_PAGE_STAYS: Sending = { keepalive: false }
const AS_THE_PAGE_LEAVES: Sending = { keepalive: true }

const pendingGestures = new Map<ToastId, Gesture>()

/** The browser adds the same listener only once. */
function awaitItsToast(toastId: ToastId, gesture: Gesture) {
  window.addEventListener('pagehide', carryOutAsThePageLeaves)
  pendingGestures.set(toastId, gesture)
}

function carryOut(toastId: ToastId, sending: Sending) {
  const gesture = pendingGestures.get(toastId)
  pendingGestures.delete(toastId)
  gesture?.(sending)
}

/**
 * Each pending gesture goes at once, by a request that outlives the page. Its toast closes, so that a page the browser
 * restores offers nothing to take back.
 */
function carryOutAsThePageLeaves() {
  for (const toastId of [...pendingGestures.keys()]) {
    carryOut(toastId, AS_THE_PAGE_LEAVES)
    toast.dismiss(toastId)
  }
}

/**
 * Sonner pauses a toast the pointer rests on, so the gesture waits with it. The toast outlives a change of page within
 * the application, and the gesture with it.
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
