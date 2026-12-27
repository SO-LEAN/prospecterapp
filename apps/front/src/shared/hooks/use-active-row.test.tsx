import { render, screen } from '@testing-library/react'
import { describe, expect, it, onTestFinished, vi } from 'vitest'
import { useActiveRow } from './use-active-row'

type Options = { focusesTheFirstRow?: boolean; landsOn?: number }

/** Two rows, each held by its button, as a list renders them. */
function TwoRows({ focusesTheFirstRow, landsOn }: Options) {
  const rows = useActiveRow<HTMLButtonElement>(2, { keys: [], onKey: () => {}, focusesTheFirstRow, landsOn })

  return (
    <ul>
      {['Première', 'Seconde'].map((name, index) => (
        <li key={name} aria-current={index === rows.active || undefined}>
          <button type="button" ref={rows.holds(index)}>
            {name}
          </button>
        </li>
      ))}
    </ul>
  )
}

/** The rows scrolled into view, by their text, with how they were scrolled. */
function theRowsScrolled() {
  const scrolled: { row: string | null; options: unknown }[] = []
  const spy = vi.spyOn(Element.prototype, 'scrollIntoView').mockImplementation(function (
    this: Element,
    options,
  ) {
    scrolled.push({ row: this.textContent, options })
  })
  onTestFinished(() => spy.mockRestore())
  return scrolled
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

  it('gives the focus to the row it lands on, once it shows', () => {
    render(<TwoRows focusesTheFirstRow landsOn={1} />)

    expect(screen.getByRole('button', { name: 'Seconde' })).toHaveFocus()
  })

  it('keeps the first row active while it lands on none', () => {
    render(<TwoRows />)

    expect(screen.getByRole('listitem', { current: true })).toHaveTextContent('Première')
  })

  it('makes the row it lands on the active one', () => {
    render(<TwoRows landsOn={1} />)

    expect(screen.getByRole('listitem', { current: true })).toHaveTextContent('Seconde')
  })

  it('scrolls the row it lands on to the middle of the screen', () => {
    const scrolled = theRowsScrolled()

    render(<TwoRows landsOn={1} />)

    expect(scrolled).toEqual([{ row: 'Seconde', options: { block: 'center' } }])
  })

  it('lands on the first row as well as on any other', () => {
    const scrolled = theRowsScrolled()

    render(<TwoRows landsOn={0} />)

    expect(scrolled).toEqual([{ row: 'Première', options: { block: 'center' } }])
  })
})
