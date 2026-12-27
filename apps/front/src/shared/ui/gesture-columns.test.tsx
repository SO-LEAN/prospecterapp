import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { onAPhone } from '@/test/a-screen'
import { DropdownMenuItem } from './dropdown-menu'
import { GestureColumns } from './gesture-columns'

const aGesture = (name: string) => ({
  button: <button type="button">{name}</button>,
  item: <DropdownMenuItem>{name}</DropdownMenuItem>,
})

const theColumns = () =>
  [...document.querySelectorAll('[data-column]')].map((column) => [
    column.getAttribute('data-column'),
    column.textContent,
  ])

describe('the gestures of a line in columns, on a wide screen', () => {
  it('puts each gesture in its column: done, then move, then missed, then the last one', () => {
    render(
      <GestureColumns
        label="Autres gestes"
        done={<button type="button">Fait</button>}
        move={aGesture('Déplacer')}
        missed={aGesture('Manqué')}
        last={aGesture('Annulé')}
      />,
    )

    expect(theColumns()).toEqual([
      ['done', 'Fait'],
      ['move', 'Déplacer'],
      ['missed', 'Manqué'],
      ['last', 'Annulé'],
    ])
  })

  it('leaves the column of a gesture the line does not offer empty, each column keeping its width', () => {
    render(
      <GestureColumns
        label="Autres gestes"
        done={<button type="button">Fait</button>}
        last={aGesture('🗑')}
      />,
    )

    expect(theColumns()).toEqual([
      ['done', 'Fait'],
      ['move', ''],
      ['missed', ''],
      ['last', '🗑'],
    ])
    expect(
      [...document.querySelectorAll('[data-column]')].map((column) =>
        [...column.classList].find((name) => name.startsWith('w-')),
      ),
    ).toEqual(['w-20', 'w-28', 'w-26', 'w-30'])
  })
})

describe('the gestures of a line on a phone', () => {
  onAPhone()

  it('keeps « Fait » at hand, and puts the other gestures in the line’s menu « ⋯ »', async () => {
    render(
      <GestureColumns
        label="Autres gestes"
        done={<button type="button">Fait</button>}
        move={aGesture('Déplacer')}
        missed={aGesture('Manqué')}
        last={aGesture('Annulé')}
      />,
    )

    expect(screen.getAllByRole('button').map((button) => button.textContent || button.ariaLabel)).toEqual([
      'Fait',
      'Autres gestes',
    ])
    await userEvent.click(screen.getByRole('button', { name: 'Autres gestes' }))
    expect(
      within(await screen.findByRole('menu'))
        .getAllByRole('menuitem')
        .map((item) => item.textContent),
    ).toEqual(['Déplacer', 'Manqué', 'Annulé'])
  })

  it('puts in its menu only the gestures the line offers', async () => {
    render(
      <GestureColumns
        label="Autres gestes"
        done={<button type="button">Fait</button>}
        missed={aGesture('Manqué')}
      />,
    )

    await userEvent.click(screen.getByRole('button', { name: 'Autres gestes' }))
    expect(
      within(await screen.findByRole('menu'))
        .getAllByRole('menuitem')
        .map((item) => item.textContent),
    ).toEqual(['Manqué'])
  })

  it('offers no menu when the line offers no other gesture', () => {
    render(<GestureColumns label="Autres gestes" done={<button type="button">Fait</button>} />)

    expect(screen.getAllByRole('button').map((button) => button.textContent)).toEqual(['Fait'])
  })

  it('leaves the menu’s room empty when the line offers no other gesture, so that « Fait » keeps its place', () => {
    render(<GestureColumns label="Autres gestes" done={<button type="button">Fait</button>} />)

    expect(theColumns()).toEqual([
      ['done', 'Fait'],
      ['menu', ''],
    ])
    expect(document.querySelector('[data-column="menu"]')).toHaveClass('size-8', 'shrink-0')
  })

  it('puts the menu in its column', () => {
    render(
      <GestureColumns
        label="Autres gestes"
        done={<button type="button">Fait</button>}
        missed={aGesture('Manqué')}
      />,
    )

    expect(
      within(document.querySelector('[data-column="menu"]') as HTMLElement).getByRole('button', {
        name: 'Autres gestes',
      }),
    ).toBeInTheDocument()
  })
})
