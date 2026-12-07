import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { Confirmation } from './confirmation'

/** A confirmation open as the page shows, which says whether it is still open. */
function ConfirmationShown({ onConfirm }: { onConfirm: () => void }) {
  const [open, setOpen] = useState(true)

  return (
    <>
      <p>{open ? 'Ouverte' : 'Fermée'}</p>
      <Confirmation
        open={open}
        onOpenChange={setOpen}
        title="Supprimer « Finaliser le rapport » ?"
        description="Elle disparaîtra de vos actions."
        keep="Garder"
        confirm="Supprimer"
        onConfirm={onConfirm}
      >
        <p>Ce qui précise le geste</p>
      </Confirmation>
    </>
  )
}

const theDialog = () => screen.getByRole('dialog', { name: 'Supprimer « Finaliser le rapport » ?' })

describe('a confirmation', () => {
  it('asks its question, says what follows, and shows what makes the gesture precise', () => {
    render(<ConfirmationShown onConfirm={vi.fn()} />)

    expect(theDialog()).toHaveAccessibleDescription('Elle disparaîtra de vos actions.')
    expect(within(theDialog()).getByText('Ce qui précise le geste')).toBeInTheDocument()
  })

  it('confirms on Enter, once, and closes', async () => {
    const onConfirm = vi.fn()
    render(<ConfirmationShown onConfirm={onConfirm} />)

    await userEvent.keyboard('{Enter}')

    expect(onConfirm).toHaveBeenCalledOnce()
    expect(screen.getByText('Fermée')).toBeInTheDocument()
  })

  it.each([
    ['Escape', () => userEvent.keyboard('{Escape}')],
    [
      'its button that keeps',
      () => userEvent.click(within(theDialog()).getByRole('button', { name: 'Garder' })),
    ],
  ])('gives up on %s, and closes', async (_, givingUp) => {
    const onConfirm = vi.fn()
    render(<ConfirmationShown onConfirm={onConfirm} />)

    await givingUp()

    expect(onConfirm).not.toHaveBeenCalled()
    expect(screen.getByText('Fermée')).toBeInTheDocument()
  })
})
