import { act, fireEvent, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, type MockInstance, vi } from 'vitest'
import { TooltipProvider } from '@/shared/ui/tooltip'
import { renderInARouter } from '@/test/render-in-a-router'
import type { ContactInList } from '../queries'
import { ContactsTable, type OnContactGesture } from './contacts-table'

/** The table's rows open their contact's preview. */

const NICOLAS = '0190a1c0-0000-7000-8000-000000000007'
const JULIE = '0190a1c0-0000-7000-8000-000000000008'

const aContact = (id: string, firstName: string, lastName: string): ContactInList => ({
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id,
  name: { firstName, lastName },
  title: 'x',
  jobTitle: 'Engineering Manager',
  contactDetails: { email: 'contact@safran.test', phoneNumber: null, links: [] },
  masked: false,
  organizations: [],
  tags: { own: [], inherited: [], automatic: [], toAttach: false },
  _links: { self: { href: `/api/contacts/${id}`, method: 'GET' } },
})

const nicolas = aContact(NICOLAS, 'Nicolas', 'Bonnet')
const julie = aContact(JULIE, 'Julie', 'Martin')

async function renderTheTableWithItsHandlers(previewed: string | null = null) {
  const handlers = { onPreview: vi.fn(), onChoose: vi.fn(), onOpen: vi.fn(), onClose: vi.fn() }
  const onGesture = vi.fn<OnContactGesture>()
  await renderInARouter(
    <TooltipProvider>
      <ContactsTable contacts={[nicolas, julie]} preview={{ previewed, ...handlers }} onGesture={onGesture} />
    </TooltipProvider>,
  )
  return { ...handlers, onGesture }
}

async function renderTheTable(previewed: string | null = null) {
  return (await renderTheTableWithItsHandlers(previewed)).onPreview
}

const rowOf = (name: string) => screen.getByRole('link', { name }).closest('tr') as HTMLElement

describe('previewing a contact from the table', () => {
  it('previews the contact of the row clicked', async () => {
    const onPreview = await renderTheTable()

    await userEvent.click(within(rowOf('Julie Martin')).getByText('Engineering Manager'))

    expect(onPreview).toHaveBeenCalledExactlyOnceWith(julie)
  })

  it("leaves a row's links and buttons to their own actions", async () => {
    const onPreview = await renderTheTable()

    await userEvent.click(within(rowOf('Julie Martin')).getByRole('link', { name: 'Écrire à Julie Martin' }))

    expect(onPreview).not.toHaveBeenCalled()
  })

  it("keeps the previewed contact's button pressed, and the others released", async () => {
    await renderTheTable(NICOLAS)

    expect(screen.getByRole('button', { name: 'Aperçu de Nicolas Bonnet' })).toHaveAttribute(
      'aria-pressed',
      'true',
    )
    expect(screen.getByRole('button', { name: 'Aperçu de Julie Martin' })).toHaveAttribute(
      'aria-pressed',
      'false',
    )
  })

  it("highlights the previewed contact's row", async () => {
    await renderTheTable(NICOLAS)

    expect(rowOf('Nicolas Bonnet')).toHaveAttribute('data-previewed', 'true')
    expect(rowOf('Julie Martin')).not.toHaveAttribute('data-previewed')
  })

  it('makes the previewed row the active one, so that the keys go on from it', async () => {
    await renderTheTable(JULIE)

    expect(rowOf('Julie Martin')).toHaveAttribute('data-active', 'true')
    expect(rowOf('Nicolas Bonnet')).not.toHaveAttribute('data-active')
  })

  it("previews a row's contact from its button", async () => {
    const onPreview = await renderTheTable(NICOLAS)

    await userEvent.click(screen.getByRole('button', { name: 'Aperçu de Julie Martin' }))

    expect(onPreview).toHaveBeenCalledExactlyOnceWith(julie)
  })

  it('moves the focus to the row it previews on a click', async () => {
    await renderTheTable()

    await userEvent.click(within(rowOf('Julie Martin')).getByText('Engineering Manager'))

    expect(screen.getByRole('button', { name: 'Aperçu de Julie Martin' })).toHaveFocus()
  })

  it('leaves the list where it is when it moves the focus to the row clicked', async () => {
    await renderTheTable()
    const focus = vi.spyOn(screen.getByRole('button', { name: 'Aperçu de Julie Martin' }), 'focus')

    await userEvent.click(within(rowOf('Julie Martin')).getByText('Engineering Manager'))

    expect(focus).toHaveBeenCalled()
    expect(focusesThatScroll(focus)).toEqual([])
  })
})

/** The calls that gave an element the focus and let the browser scroll it into view. */
const focusesThatScroll = (focus: MockInstance<HTMLElement['focus']>) =>
  focus.mock.calls.filter(([options]) => !options?.preventScroll)

describe('the gestures on the active row', () => {
  it('highlights the active row only, the first one until the pointer moves over another', async () => {
    await renderTheTable()
    expect(rowOf('Nicolas Bonnet')).toHaveAttribute('data-active', 'true')

    await userEvent.hover(rowOf('Julie Martin'))

    expect(rowOf('Julie Martin')).toHaveAttribute('data-active', 'true')
    expect(rowOf('Nicolas Bonnet')).not.toHaveAttribute('data-active')
    expect(screen.getByRole('button', { name: 'Aperçu de Julie Martin' })).toHaveFocus()
  })

  it.each([
    ['l', 'note'],
    ['p', 'plan'],
    ['a', 'toDo'],
  ])('answers %s with the gesture %s on the row the pointer moved over', async (key, gesture) => {
    const { onGesture } = await renderTheTableWithItsHandlers(NICOLAS)

    await userEvent.hover(rowOf('Julie Martin'))
    await userEvent.keyboard(key)

    expect(onGesture).toHaveBeenCalledExactlyOnceWith(gesture, julie)
  })
})

describe('previewing contacts with the keyboard', () => {
  it('previews the next contact with J, before anything holds the focus', async () => {
    const onPreview = await renderTheTable(NICOLAS)

    await userEvent.keyboard('j')

    expect(onPreview).toHaveBeenCalledExactlyOnceWith(julie)
    expect(screen.getByRole('button', { name: 'Aperçu de Julie Martin' })).toHaveFocus()
  })

  it('brings the contact it previews with J into view', async () => {
    await renderTheTable(NICOLAS)
    const focus = vi.spyOn(screen.getByRole('button', { name: 'Aperçu de Julie Martin' }), 'focus')

    await userEvent.keyboard('j')

    expect(focusesThatScroll(focus)).toHaveLength(1)
  })

  it('moves to the next row with J, and previews no one while the preview is closed', async () => {
    const onPreview = await renderTheTable()

    await userEvent.keyboard('j')

    expect(onPreview).not.toHaveBeenCalled()
    expect(screen.getByRole('button', { name: 'Aperçu de Julie Martin' })).toHaveFocus()
  })

  it('previews the next contact with the down arrow', async () => {
    const onPreview = await renderTheTable(NICOLAS)
    screen.getByRole('button', { name: 'Aperçu de Nicolas Bonnet' }).focus()

    await userEvent.keyboard('{ArrowDown}')

    expect(onPreview).toHaveBeenCalledExactlyOnceWith(julie)
    expect(screen.getByRole('button', { name: 'Aperçu de Julie Martin' })).toHaveFocus()
  })

  it('previews the previous contact with the up arrow', async () => {
    const onPreview = await renderTheTable(JULIE)
    screen.getByRole('button', { name: 'Aperçu de Julie Martin' }).focus()

    await userEvent.keyboard('{ArrowUp}')

    expect(onPreview).toHaveBeenCalledExactlyOnceWith(nicolas)
    expect(screen.getByRole('button', { name: 'Aperçu de Nicolas Bonnet' })).toHaveFocus()
  })

  it('keeps the page from scrolling with the arrows', async () => {
    await renderTheTable(NICOLAS)

    const scrolls = fireEvent.keyDown(screen.getByRole('button', { name: 'Aperçu de Nicolas Bonnet' }), {
      key: 'ArrowDown',
    })

    expect(scrolls).toBe(false)
  })

  it('stays on the last contact with the down arrow', async () => {
    const onPreview = await renderTheTable(JULIE)
    screen.getByRole('button', { name: 'Aperçu de Julie Martin' }).focus()

    await userEvent.keyboard('{ArrowDown}')

    expect(onPreview).not.toHaveBeenCalled()
    expect(screen.getByRole('button', { name: 'Aperçu de Julie Martin' })).toHaveFocus()
  })

  it('previews the active contact with Enter, before anything holds the focus', async () => {
    const { onPreview, onOpen } = await renderTheTableWithItsHandlers()

    await userEvent.keyboard('{Enter}')

    expect(onPreview).toHaveBeenCalledExactlyOnceWith(nicolas)
    expect(onOpen).not.toHaveBeenCalled()
  })

  it('previews the active contact with Enter while the preview shows another one', async () => {
    const { onPreview, onOpen } = await renderTheTableWithItsHandlers(NICOLAS)

    await userEvent.hover(rowOf('Julie Martin'))
    await userEvent.keyboard('{Enter}')

    expect(onPreview).toHaveBeenCalledExactlyOnceWith(julie)
    expect(onOpen).not.toHaveBeenCalled()
  })

  it('opens the card of the contact previewed with Enter', async () => {
    const { onPreview, onOpen } = await renderTheTableWithItsHandlers(JULIE)
    screen.getByRole('button', { name: 'Aperçu de Julie Martin' }).focus()

    await userEvent.keyboard('{Enter}')

    expect(onOpen).toHaveBeenCalledExactlyOnceWith(julie)
    expect(onPreview).not.toHaveBeenCalled()
  })

  it('closes the preview with Escape', async () => {
    const { onClose } = await renderTheTableWithItsHandlers(JULIE)
    screen.getByRole('button', { name: 'Aperçu de Julie Martin' }).focus()

    await userEvent.keyboard('{Escape}')

    expect(onClose).toHaveBeenCalledOnce()
  })

  it('closes the preview with Escape wherever the focus is, but in a field', async () => {
    const { onClose } = await renderTheTableWithItsHandlers(JULIE)
    act(() => screen.getByRole('link', { name: 'Julie Martin' }).focus())

    await userEvent.keyboard('{Escape}')

    expect(onClose).toHaveBeenCalledOnce()
  })

  it('names the keys it answers to on the button that answers them', async () => {
    await renderTheTable(NICOLAS)

    expect(screen.getByRole('button', { name: 'Aperçu de Nicolas Bonnet' })).toHaveAttribute(
      'aria-keyshortcuts',
      'ArrowDown J ArrowUp K Enter Escape L P A',
    )
  })

  it('leaves the other keys to the page', async () => {
    const { onPreview, onOpen, onClose, onGesture } = await renderTheTableWithItsHandlers(JULIE)
    screen.getByRole('button', { name: 'Aperçu de Julie Martin' }).focus()

    await userEvent.keyboard('x')

    expect([onPreview, onOpen, onClose, onGesture].map((handler) => handler.mock.calls.length)).toEqual([
      0, 0, 0, 0,
    ])
  })
})
