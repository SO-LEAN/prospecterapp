import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { useActiveRow } from './use-active-row'

/** Two rows, each held by its button, as a list renders them. */
function TwoRows({ focusesTheFirstRow }: { focusesTheFirstRow?: boolean }) {
  const rows = useActiveRow<HTMLButtonElement>(2, { keys: [], onKey: () => {}, focusesTheFirstRow })

  return (
    <ul>
      {['Première', 'Seconde'].map((name, index) => (
        <li key={name}>
          <button type="button" ref={rows.holds(index)}>
            {name}
          </button>
        </li>
      ))}
    </ul>
  )
}

describe('a list’s active row', () => {
  it('leaves the focus where it is when the list opens, unless the list asks for it', () => {
    render(<TwoRows />)

    expect(document.body).toHaveFocus()
  })

  it('gives the first row the focus when the list opens, once the list asks for it', () => {
    render(<TwoRows focusesTheFirstRow />)

    expect(screen.getByRole('button', { name: 'Première' })).toHaveFocus()
  })
})
