import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { type KeyShortcut, keyNamed, useKeysReadBy, useShortcutsShown } from '@/shared/hooks/use-shortcuts'
import { CardWithKeys, KeysReminder } from './card-with-keys'

/** What a card's X does, given to each card. */
type Pressed = (card: string) => void

/** Reads X, whatever its case, and says which card read it. */
function ReadsX({ card, onX }: { card: string; onX: Pressed }) {
  useKeysReadBy(
    (event) => keyNamed(event.key) === 'X' || undefined,
    () => onX(card),
  )

  return <button type="button">{`Bouton de ${card}`}</button>
}

type Cards = {
  onX: Pressed
  secondOpensActive?: boolean
  /** Whether the first card still holds what reads X. */
  firstReads?: boolean
}

/**
 * A page with two cards that both read X, the second one active as the page opens unless told otherwise, and a third
 * card that reads no key.
 */
function CardsOnAPage({ onX, secondOpensActive = true, firstReads = true }: Cards) {
  return (
    <>
      <CardWithKeys aria-label="Première">
        {firstReads ? <ReadsX card="Première" onX={onX} /> : 'Plus de touche'}
      </CardWithKeys>
      <CardWithKeys aria-label="Seconde" opensActive={secondOpensActive}>
        <ReadsX card="Seconde" onX={onX} />
      </CardWithKeys>
      <CardWithKeys aria-label="Troisième">Aucune touche</CardWithKeys>
    </>
  )
}

/** A first card where X is read once, or twice when both of its components read it, beside an active second card. */
function FirstReadingTwice({ onX, both }: { onX: Pressed; both: boolean }) {
  return (
    <>
      <CardWithKeys aria-label="Première">
        <ReadsX card="Première" onX={onX} />
        {both && <ReadsX card="Première, encore" onX={onX} />}
      </CardWithKeys>
      <CardWithKeys aria-label="Seconde" opensActive>
        <ReadsX card="Seconde" onX={onX} />
      </CardWithKeys>
    </>
  )
}

describe('a page’s cards with keys', () => {
  it('gives the keys to the card active as the page opens, and to it alone', async () => {
    const onX = vi.fn<Pressed>()
    render(<CardsOnAPage onX={onX} />)

    await userEvent.keyboard('x')

    expect(onX.mock.calls).toEqual([['Seconde']])
  })

  it('marks the active card among the cards that read keys, and it alone', async () => {
    render(<CardsOnAPage onX={() => {}} />)

    await userEvent.pointer({ keys: '[MouseLeft]', target: screen.getByLabelText('Première') })

    expect(screen.getByLabelText('Première')).toHaveAttribute('data-active')
    expect(screen.getByLabelText('Seconde')).not.toHaveAttribute('data-active')
    expect(screen.getByLabelText('Troisième')).not.toHaveAttribute('data-active')
  })

  it('marks no card when a single card reads keys, however many of its components read them', () => {
    render(
      <CardWithKeys aria-label="Seule" opensActive>
        <ReadsX card="Seule" onX={() => {}} />
        <ReadsX card="Seule, encore" onX={() => {}} />
      </CardWithKeys>,
    )

    expect(screen.getByLabelText('Seule')).not.toHaveAttribute('data-active')
  })

  it('gives the keys to the first card that reads them when no card opens active', async () => {
    const onX = vi.fn<Pressed>()
    render(<CardsOnAPage onX={onX} secondOpensActive={false} />)

    await userEvent.keyboard('x')

    expect(onX.mock.calls).toEqual([['Première']])
  })

  it('gives the keys to the card I click in, and to it alone', async () => {
    const onX = vi.fn<Pressed>()
    render(<CardsOnAPage onX={onX} />)

    await userEvent.pointer({ keys: '[MouseLeft]', target: screen.getByLabelText('Première') })
    await userEvent.keyboard('x')

    expect(onX.mock.calls).toEqual([['Première']])
  })

  it('gives the keys to the card the focus moves into', async () => {
    const onX = vi.fn<Pressed>()
    render(<CardsOnAPage onX={onX} />)

    await userEvent.tab()
    await userEvent.keyboard('x')

    expect(screen.getByRole('button', { name: 'Bouton de Première' })).toHaveFocus()
    expect(onX.mock.calls).toEqual([['Première']])
  })

  it('gives the keys back to the card active as the page opens once the card I chose reads none', async () => {
    const onX = vi.fn<Pressed>()
    const { rerender } = render(<CardsOnAPage onX={onX} />)
    await userEvent.pointer({ keys: '[MouseLeft]', target: screen.getByLabelText('Première') })

    rerender(<CardsOnAPage onX={onX} firstReads={false} />)
    await userEvent.keyboard('x')

    expect(onX.mock.calls).toEqual([['Seconde']])
  })

  it('keeps the keys on the card I chose while one of its components still reads them', async () => {
    const onX = vi.fn<Pressed>()
    const { rerender } = render(<FirstReadingTwice onX={onX} both />)
    await userEvent.pointer({ keys: '[MouseLeft]', target: screen.getByLabelText('Première') })

    rerender(<FirstReadingTwice onX={onX} both={false} />)
    await userEvent.keyboard('x')

    expect(onX.mock.calls).toEqual([['Première']])
  })

  it('keeps the keys on the card I chose when I click in a card that reads none', async () => {
    const onX = vi.fn<Pressed>()
    render(<CardsOnAPage onX={onX} />)
    await userEvent.pointer({ keys: '[MouseLeft]', target: screen.getByLabelText('Première') })

    await userEvent.pointer({ keys: '[MouseLeft]', target: screen.getByLabelText('Troisième') })
    await userEvent.keyboard('x')

    expect(onX.mock.calls).toEqual([['Première']])
  })
})

type Listing = { name: string; shortcuts: readonly KeyShortcut[]; lines?: number }

/** A component that reads the keys it publishes, in a card of two lines unless told otherwise, whose header lists them. */
function CardListingItsKeys({ name, shortcuts, lines = 2 }: Listing) {
  return (
    <CardWithKeys aria-label={name}>
      <KeysReminder lines={lines} />
      <Publishes shortcuts={shortcuts} />
    </CardWithKeys>
  )
}

function Publishes({ shortcuts }: { shortcuts: readonly KeyShortcut[] }) {
  useKeysReadBy(
    () => undefined,
    () => {},
  )
  useShortcutsShown(shortcuts)

  return null
}

const MOVES_AND_DONE: readonly KeyShortcut[] = [
  { keys: ['J'], does: 'nextLine' },
  { keys: ['K'], does: 'previousLine' },
  { keys: ['F'], does: 'done' },
  { keys: ['R'], does: 'postponeOrMove' },
  { keys: ['E'], does: 'done' },
]

describe('the list of a card’s keys', () => {
  it('lists the active card’s keys that move from line to line, and no other key', async () => {
    render(
      <>
        <CardListingItsKeys name="Première" shortcuts={MOVES_AND_DONE} />
        <CardListingItsKeys name="Seconde" shortcuts={[{ keys: ['P'], does: 'plan' }]} />
      </>,
    )

    const reminder = within(screen.getByLabelText('Première')).getByRole('list', {
      name: 'Touches de la carte',
    })
    expect(
      within(reminder)
        .getAllByRole('listitem')
        .map((group) => group.textContent),
    ).toEqual(['JKnaviguer'])
    expect(reminder).not.toHaveClass('invisible')
    expect(within(screen.getByLabelText('Seconde')).queryByRole('list')).not.toBeInTheDocument()
  })

  it('keeps its place in an inactive card, hidden, so that the card does not grow once it becomes active', () => {
    render(
      <>
        <CardListingItsKeys name="Première" shortcuts={MOVES_AND_DONE} />
        <CardListingItsKeys name="Seconde" shortcuts={MOVES_AND_DONE} />
      </>,
    )

    const hidden = within(screen.getByLabelText('Seconde')).getByRole('list', { hidden: true })
    expect(hidden).toHaveAttribute('aria-hidden', 'true')
    expect(hidden).toHaveClass('invisible')
    expect(hidden).toHaveTextContent('JKnaviguer')
  })

  it('keeps its place, hidden, in a card of a single line, where no key moves from line to line', () => {
    render(<CardListingItsKeys name="Seule" shortcuts={MOVES_AND_DONE} lines={1} />)

    const hidden = screen.getByRole('list', { hidden: true })
    expect(hidden).toHaveAttribute('aria-hidden', 'true')
    expect(hidden).toHaveClass('invisible')
    expect(hidden).toHaveTextContent('JKnaviguer')
  })

  it('recalls nothing in a card whose keys do not move from line to line', () => {
    render(<CardListingItsKeys name="Seule" shortcuts={[{ keys: ['P'], does: 'plan' }]} />)

    expect(
      within(screen.getByRole('list', { name: 'Touches de la carte' })).queryAllByRole('listitem'),
    ).toEqual([])
  })

  it('shows a named key by the word the help shows it by', () => {
    render(<CardListingItsKeys name="Seule" shortcuts={[{ keys: ['ArrowDown'], does: 'nextLine' }]} />)

    expect(screen.getByRole('list', { name: 'Touches de la carte' })).toHaveTextContent('↓naviguer')
  })
})
