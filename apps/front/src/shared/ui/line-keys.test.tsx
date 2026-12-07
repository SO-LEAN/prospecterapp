import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { Button } from './button'
import { LineKbd, LineWithKeys } from './line-keys'

describe('a button’s key on a line that answers keys', () => {
  it('shows a named key by the word the help shows it by', () => {
    render(
      <LineWithKeys answering>
        <Button aria-keyshortcuts="Delete">
          Supprimer <LineKbd shortcut="Delete" />
        </Button>
      </LineWithKeys>,
    )

    expect(screen.getByRole('button', { name: 'Supprimer' }).querySelector('kbd')).toHaveTextContent(
      /^Suppr$/,
    )
  })
})
