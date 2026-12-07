import { readFileSync } from 'node:fs'
import { act, render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { Toaster } from './sonner'
import { UNDO_TOAST_DURATION_MS, useUndoable, useUndoToast } from './undo-toast'

vi.mock('@/shared/stores/preferences', () => ({ useResolvedTheme: () => 'light' }))

/** How long sonner lets a toast leave before it takes it out of the page. */
const LEAVING = 400

/** Read from the disk, from the front's root where Vitest runs: Vitest empties a stylesheet it imports. */
const styles = readFileSync('src/app/styles.css', 'utf8')

function Gesture({ undo }: { undo?: () => void }) {
  const showTheUndoToast = useUndoToast()
  return (
    <button type="button" onClick={() => showTheUndoToast('Action faite', undo)}>
      Cocher
    </button>
  )
}

/** The bar a toast empties while its « Annuler » lasts. It is drawn only, so a screen reader does not hear it. */
const theCountdownOf = (told: HTMLElement) =>
  told.closest('[data-sonner-toast]')?.querySelector('[data-countdown][aria-hidden="true"]')

async function aGestureJustDone(undo?: () => void) {
  render(
    <>
      <Gesture undo={undo} />
      <Toaster closeButton />
    </>,
  )
  await userEvent.click(screen.getByRole('button', { name: 'Cocher' }))
  return screen.findByText('Action faite')
}

describe('the undo toast', () => {
  /** Sonner keeps its toasts from one test to the next until they are closed and gone. */
  afterEach(async () => {
    vi.useRealTimers()
    act(() => {
      toast.dismiss()
    })
    await waitFor(() => expect(document.querySelector('[data-sonner-toast]')).toBeNull())
  })

  it('offers « Annuler », which undoes the gesture', async () => {
    const undo = vi.fn()
    await aGestureJustDone(undo)

    await userEvent.click(screen.getByRole('button', { name: 'Annuler' }))

    expect(undo).toHaveBeenCalledOnce()
  })

  it('stays 6 seconds', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    await aGestureJustDone(vi.fn())

    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS - 100))
    expect(screen.getByText('Action faite')).toBeInTheDocument()

    await act(() => vi.advanceTimersByTimeAsync(100 + LEAVING))
    expect(screen.queryByText('Action faite')).not.toBeInTheDocument()
    expect(UNDO_TOAST_DURATION_MS).toBe(6000)
  })

  it('closes on Escape, without undoing', async () => {
    const undo = vi.fn()
    await aGestureJustDone(undo)

    await userEvent.keyboard('{Escape}')

    await vi.waitFor(() => expect(screen.queryByText('Action faite')).not.toBeInTheDocument())
    expect(undo).not.toHaveBeenCalled()
  })

  it('closes by its cross, without undoing', async () => {
    const undo = vi.fn()
    await aGestureJustDone(undo)

    await userEvent.click(screen.getByRole('button', { name: 'Fermer' }))

    await vi.waitFor(() => expect(screen.queryByText('Action faite')).not.toBeInTheDocument())
    expect(undo).not.toHaveBeenCalled()
  })

  it('shows a bar that empties until « Annuler » is no longer offered', async () => {
    const told = await aGestureJustDone(vi.fn())

    expect(theCountdownOf(told)).toHaveClass('animate-undo-countdown')
  })

  it('empties its bar in the time « Annuler » lasts', () => {
    expect(styles).toContain(
      `--animate-undo-countdown: undo-countdown ${UNDO_TOAST_DURATION_MS / 1000}s linear forwards;`,
    )
  })

  it('pauses its bar while sonner expands the toasts and pauses them, on hover or by its hotkey', async () => {
    const told = await aGestureJustDone(vi.fn())

    expect(told.closest('[data-sonner-toast]')).toHaveAttribute('data-expanded', 'false')
    expect(theCountdownOf(told)).toHaveClass('in-data-[expanded=true]:[animation-play-state:paused]')
  })

  it('offers nothing to undo when the gesture cannot be undone, and no bar', async () => {
    const told = await aGestureJustDone()

    expect(screen.queryByRole('button', { name: 'Annuler' })).not.toBeInTheDocument()
    expect(theCountdownOf(told)).toBeNull()
  })
})

function DeferredGesture({ gesture, takenBack }: { gesture: () => void; takenBack?: () => void }) {
  const undoable = useUndoable()
  return (
    <button type="button" onClick={() => undoable('Action supprimée', gesture, takenBack)}>
      Supprimer
    </button>
  )
}

async function aDeferredGestureJustDone(gesture: () => void, takenBack?: () => void) {
  vi.useFakeTimers({ shouldAdvanceTime: true })
  const user = userEvent.setup({ advanceTimers: (delay) => vi.advanceTimersByTime(delay) })
  render(
    <>
      <DeferredGesture gesture={gesture} takenBack={takenBack} />
      <Toaster />
    </>,
  )
  await user.click(screen.getByRole('button', { name: 'Supprimer' }))
  await screen.findByText('Action supprimée')
  return user
}

/** A reload, a closed tab or another address: the browser tells the page it leaves, and its toasts then leave. */
async function thePageLeaves() {
  act(() => {
    window.dispatchEvent(new PageTransitionEvent('pagehide'))
  })
  await act(() => vi.advanceTimersByTimeAsync(LEAVING))
  await act(() => vi.advanceTimersByTimeAsync(LEAVING))
}

describe('a gesture its toast can take back', () => {
  afterEach(async () => {
    vi.useRealTimers()
    act(() => {
      toast.dismiss()
    })
    await waitFor(() => expect(document.querySelector('[data-sonner-toast]')).toBeNull())
  })

  it('is carried out once its toast closes, and not before', async () => {
    const gesture = vi.fn()
    await aDeferredGestureJustDone(gesture)

    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS - 100))
    expect(screen.getByText('Action supprimée')).toBeInTheDocument()
    expect(gesture).not.toHaveBeenCalled()

    await act(() => vi.advanceTimersByTimeAsync(100))
    expect(gesture).toHaveBeenCalledExactlyOnceWith({ keepalive: false })
    expect(screen.getByText('Action supprimée').closest('[data-sonner-toast]')).toHaveAttribute(
      'data-removed',
      'true',
    )
  })

  it('is carried out at once when Escape closes its toast', async () => {
    const gesture = vi.fn()
    const user = await aDeferredGestureJustDone(gesture)

    await user.keyboard('{Escape}')
    await act(() => vi.advanceTimersByTimeAsync(LEAVING))
    await act(() => vi.advanceTimersByTimeAsync(LEAVING))

    expect(gesture).toHaveBeenCalledOnce()
  })

  it('waits while the member keeps the pointer on its toast, which can still take it back', async () => {
    const gesture = vi.fn()
    const takenBack = vi.fn()
    const user = await aDeferredGestureJustDone(gesture, takenBack)

    await user.hover(screen.getByText('Action supprimée'))
    await act(() => vi.advanceTimersByTimeAsync(2 * UNDO_TOAST_DURATION_MS))
    expect(gesture).not.toHaveBeenCalled()

    await user.click(screen.getByRole('button', { name: 'Annuler' }))
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))
    expect(takenBack).toHaveBeenCalledOnce()
    expect(gesture).not.toHaveBeenCalled()
  })

  it('outlives the screen it was done on, its toast still there, and is carried out once its toast closes', async () => {
    const gesture = vi.fn()
    vi.useFakeTimers({ shouldAdvanceTime: true })
    const user = userEvent.setup({ advanceTimers: (delay) => vi.advanceTimersByTime(delay) })
    const { rerender } = render(
      <>
        <DeferredGesture gesture={gesture} />
        <Toaster />
      </>,
    )
    await user.click(screen.getByRole('button', { name: 'Supprimer' }))
    await screen.findByText('Action supprimée')

    rerender(<Toaster />)
    expect(screen.queryByRole('button', { name: 'Supprimer' })).not.toBeInTheDocument()
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS - 100))
    expect(screen.getByText('Action supprimée')).toBeInTheDocument()

    await act(() => vi.advanceTimersByTimeAsync(100))
    expect(gesture).toHaveBeenCalledExactlyOnceWith({ keepalive: false })
  })

  it('is carried out as the page leaves, by a request that outlives the page', async () => {
    const gesture = vi.fn()
    await aDeferredGestureJustDone(gesture)

    await thePageLeaves()

    expect(gesture).toHaveBeenCalledExactlyOnceWith({ keepalive: true })
  })

  it('leaves with its toast, so a page the browser restores offers nothing to take back', async () => {
    const gesture = vi.fn()
    await aDeferredGestureJustDone(gesture)

    await thePageLeaves()

    expect(screen.queryByText('Action supprimée')).not.toBeInTheDocument()
  })

  it('is carried out once only when the page leaves twice', async () => {
    const gesture = vi.fn()
    await aDeferredGestureJustDone(gesture)

    await thePageLeaves()
    await thePageLeaves()

    expect(gesture).toHaveBeenCalledExactlyOnceWith({ keepalive: true })
  })

  it('is not carried out again when the page leaves after its toast closed', async () => {
    const gesture = vi.fn()
    await aDeferredGestureJustDone(gesture)

    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))
    await thePageLeaves()

    expect(gesture).toHaveBeenCalledExactlyOnceWith({ keepalive: false })
  })

  it('is not carried out when the page leaves after « Annuler » took it back', async () => {
    const gesture = vi.fn()
    const user = await aDeferredGestureJustDone(gesture)

    await user.click(screen.getByRole('button', { name: 'Annuler' }))
    await thePageLeaves()

    expect(gesture).not.toHaveBeenCalled()
  })

  it('is never carried out once « Annuler » takes it back, which says so', async () => {
    const gesture = vi.fn()
    const takenBack = vi.fn()
    const user = await aDeferredGestureJustDone(gesture, takenBack)

    await user.click(screen.getByRole('button', { name: 'Annuler' }))
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    expect(takenBack).toHaveBeenCalledOnce()
    expect(gesture).not.toHaveBeenCalled()
  })
})
