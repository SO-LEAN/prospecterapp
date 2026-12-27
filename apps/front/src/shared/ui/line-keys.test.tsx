import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { describe, expect, it } from 'vitest'
import { Button } from './button'
import { KeyOfTheLine, LineWithKeys } from './line-keys'
import { TooltipProvider } from './tooltip'

/** « Supprimer », whose key is Delete, on a line that answers keys now or not, or outside such a list. */
function showTheButton(answering?: boolean) {
  const button = (
    <KeyOfTheLine shortcut="Delete" label="Supprimer">
      <Button>Supprimer</Button>
    </KeyOfTheLine>
  )
  render(
    <TooltipProvider>
      {answering === undefined ? button : <LineWithKeys answering={answering}>{button}</LineWithKeys>}
    </TooltipProvider>,
  )
  return screen.getByRole('button', { name: 'Supprimer' })
}

/** A line that starts answering keys once the focus reaches it. */
function LineAnsweringOnFocus() {
  const [answering, setAnswering] = useState(false)
  return (
    <ul>
      <li onFocus={() => setAnswering(true)}>
        <LineWithKeys answering={answering}>
          <KeyOfTheLine shortcut="F" label="Fait">
            <Button>Fait</Button>
          </KeyOfTheLine>
        </LineWithKeys>
      </li>
    </ul>
  )
}

describe('a button’s key on a line that answers keys', () => {
  it('shows its name, then its key, in a tooltip on hover, by the word the help shows it by', async () => {
    await userEvent.hover(showTheButton(true))

    expect(await screen.findByRole('tooltip')).toHaveTextContent(/^SupprimerSuppr$/)
  })

  it('shows its key in a tooltip once the focus reaches it', async () => {
    showTheButton(true)

    await userEvent.tab()

    expect(await screen.findByRole('tooltip')).toHaveTextContent(/^SupprimerSuppr$/)
  })

  it('names its key for a screen reader, and shows none in the button', () => {
    const button = showTheButton(true)

    expect(button).toHaveAttribute('aria-keyshortcuts', 'Delete')
    expect(button).toHaveTextContent(/^Supprimer$/)
  })

  it('neither shows nor names a key on a line that does not answer keys now', async () => {
    const button = showTheButton(false)

    await userEvent.hover(button)

    expect(screen.queryByRole('tooltip')).not.toBeInTheDocument()
    expect(button).not.toHaveAttribute('aria-keyshortcuts')
  })

  it('neither shows nor names a key outside a list whose lines answer keys', async () => {
    const button = showTheButton()

    await userEvent.hover(button)

    expect(screen.queryByRole('tooltip')).not.toBeInTheDocument()
    expect(button).not.toHaveAttribute('aria-keyshortcuts')
  })

  it('keeps the focus on the button whose line starts answering keys as the focus reaches it', async () => {
    render(
      <TooltipProvider>
        <LineAnsweringOnFocus />
      </TooltipProvider>,
    )

    await userEvent.tab()

    expect(screen.getByRole('button', { name: 'Fait' })).toHaveFocus()
  })

  it('keeps the button’s own slot, which the phone’s rule reads', () => {
    expect(showTheButton(true)).toHaveAttribute('data-slot', 'button')
  })
})
