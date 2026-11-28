import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { TooltipProvider } from '@/shared/ui/tooltip'
import { renderInARouter } from '@/test/render-in-a-router'
import type { ContactInList } from '../queries'
import { ContactsTable } from './contacts-table'

/** The table's rows open the preview of their contact. */

const NICOLAS = '0190a1c0-0000-7000-8000-000000000007'
const JULIE = '0190a1c0-0000-7000-8000-000000000008'

const aContact = (id: string, firstName: string, lastName: string): ContactInList => ({
  id,
  name: { firstName, lastName },
  title: 'x',
  jobTitle: 'Engineering Manager',
  contactDetails: { email: 'contact@safran.test', phoneNumber: null, links: [] },
  masked: false,
  organizations: [],
  tags: [],
  contact: { href: `/api/contacts/${id}`, method: 'GET' },
})

const nicolas = aContact(NICOLAS, 'Nicolas', 'Bonnet')
const julie = aContact(JULIE, 'Julie', 'Martin')

async function renderTheTableWithItsHandlers(previewed: string | null = null) {
  const handlers = { onPreview: vi.fn(), onOpen: vi.fn(), onClose: vi.fn() }
  await renderInARouter(
    <TooltipProvider>
      <ContactsTable contacts={[nicolas, julie]} automaticTags={[]} preview={{ previewed, ...handlers }} />
    </TooltipProvider>,
  )
  return handlers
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

  it('leaves the links and buttons of a row to what they do', async () => {
    const onPreview = await renderTheTable()

    await userEvent.click(within(rowOf('Julie Martin')).getByRole('link', { name: 'Écrire à Julie Martin' }))

    expect(onPreview).not.toHaveBeenCalled()
  })

  it('offers each row a button that previews its contact, pressed while it shows', async () => {
    const onPreview = await renderTheTable(NICOLAS)

    expect(screen.getByRole('button', { name: 'Aperçu de Nicolas Bonnet' })).toHaveAttribute(
      'aria-pressed',
      'true',
    )
    const julies = screen.getByRole('button', { name: 'Aperçu de Julie Martin' })
    expect(julies).toHaveAttribute('aria-pressed', 'false')
    await userEvent.click(julies)
    expect(onPreview).toHaveBeenCalledExactlyOnceWith(julie)
  })

  it('moves the focus to the row it previews on a click', async () => {
    await renderTheTable()

    await userEvent.click(within(rowOf('Julie Martin')).getByText('Engineering Manager'))

    expect(screen.getByRole('button', { name: 'Aperçu de Julie Martin' })).toHaveFocus()
  })
})

describe('previewing contacts with the keyboard', () => {
  it('previews the next contact with the down arrow, and the previous one with the up arrow', async () => {
    const onPreview = await renderTheTable(NICOLAS)
    screen.getByRole('button', { name: 'Aperçu de Nicolas Bonnet' }).focus()

    await userEvent.keyboard('{ArrowDown}')
    expect(onPreview).toHaveBeenLastCalledWith(julie)
    expect(screen.getByRole('button', { name: 'Aperçu de Julie Martin' })).toHaveFocus()

    await userEvent.keyboard('{ArrowUp}')
    expect(onPreview).toHaveBeenLastCalledWith(nicolas)
    expect(screen.getByRole('button', { name: 'Aperçu de Nicolas Bonnet' })).toHaveFocus()
  })

  it('stays on the last contact with the down arrow', async () => {
    const onPreview = await renderTheTable(JULIE)
    screen.getByRole('button', { name: 'Aperçu de Julie Martin' }).focus()

    await userEvent.keyboard('{ArrowDown}')

    expect(onPreview).not.toHaveBeenCalled()
    expect(screen.getByRole('button', { name: 'Aperçu de Julie Martin' })).toHaveFocus()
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
})
