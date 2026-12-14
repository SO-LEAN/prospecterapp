import { act, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, type MockInstance, vi } from 'vitest'
import { TooltipProvider } from '@/shared/ui/tooltip'
import { renderInARouter } from '@/test/render-in-a-router'
import type { OrganizationInList } from '../queries'
import { type OnGesture, OrganizationsTable } from './organizations-table'

/** The table's rows open their organization's preview. */

const ACME = '0190a1c0-0000-7000-8000-000000000003'
const SAFRAN = '0190a1c0-0000-7000-8000-000000000001'
const LOVELACE = '0190a1c0-0000-7000-8000-000000000002'

const anOrganization = (
  id: string,
  name: string,
  duplicates: OrganizationInList[] = [],
): OrganizationInList => ({
  id,
  prospectingStatus: 'neverContacted',
  name,
  city: 'Paris',
  possibleDuplicates: duplicates.map((duplicate) => ({
    id: duplicate.id,
    name: duplicate.name,
    _links: { self: { href: `/api/organizations/${duplicate.id}`, method: 'GET' } },
  })),
  contacts: 0,
  contactsFound: [],
  tags: { own: [], automatic: [] },
})

const acme = anOrganization(ACME, 'Acme SAS')
const lovelace = anOrganization(LOVELACE, 'Lovelace SA')
const safran = anOrganization(SAFRAN, 'Safran SA', [lovelace])

async function renderTheTableWithItsHandlers(previewed: string | null = null) {
  const handlers = { onPreview: vi.fn(), onChoose: vi.fn(), onOpen: vi.fn(), onClose: vi.fn() }
  const onGesture = vi.fn<OnGesture>()
  await renderInARouter(
    <TooltipProvider>
      <OrganizationsTable
        organizations={[acme, safran]}
        preview={{ previewed, ...handlers }}
        onGesture={onGesture}
      />
    </TooltipProvider>,
  )
  return { ...handlers, onGesture }
}

async function renderTheTable(previewed: string | null = null) {
  return (await renderTheTableWithItsHandlers(previewed)).onPreview
}

const rowOf = (name: string) => screen.getByRole('link', { name }).closest('tr') as HTMLElement

const previewButtonOf = (name: string) =>
  screen.getByRole('button', { name: new RegExp(`^Aperçu d(e |’)${name}$`) })

/** The calls that gave an element the focus and let the browser scroll it into view. */
const focusesThatScroll = (focus: MockInstance<HTMLElement['focus']>) =>
  focus.mock.calls.filter(([options]) => !options?.preventScroll)

describe('previewing an organization from the table', () => {
  it('previews the organization of the row clicked', async () => {
    const onPreview = await renderTheTable()

    await userEvent.click(within(rowOf('Safran SA')).getByText('Paris'))

    expect(onPreview).toHaveBeenCalledExactlyOnceWith(safran)
  })

  it("leaves a row's links to their own action", async () => {
    const onPreview = await renderTheTable()

    await userEvent.click(within(rowOf('Safran SA')).getByRole('link', { name: 'Lovelace SA' }))

    expect(onPreview).not.toHaveBeenCalled()
  })

  it("keeps the previewed organization's button pressed, and the others released", async () => {
    await renderTheTable(SAFRAN)

    expect(previewButtonOf('Safran SA')).toHaveAttribute('aria-pressed', 'true')
    expect(previewButtonOf('Acme SAS')).toHaveAttribute('aria-pressed', 'false')
  })

  it("highlights the previewed organization's row", async () => {
    await renderTheTable(SAFRAN)

    expect(rowOf('Safran SA')).toHaveAttribute('data-previewed', 'true')
    expect(rowOf('Acme SAS')).not.toHaveAttribute('data-previewed')
  })

  it('makes the previewed row the active one, so that the keys go on from it', async () => {
    await renderTheTable(SAFRAN)

    expect(rowOf('Safran SA')).toHaveAttribute('data-active', 'true')
    expect(rowOf('Acme SAS')).not.toHaveAttribute('data-active')
  })

  it("previews a row's organization from its button", async () => {
    const onPreview = await renderTheTable(ACME)

    await userEvent.click(previewButtonOf('Safran SA'))

    expect(onPreview).toHaveBeenCalledExactlyOnceWith(safran)
  })

  it('moves the focus to the row it previews on a click', async () => {
    await renderTheTable()

    await userEvent.click(within(rowOf('Safran SA')).getByText('Paris'))

    expect(previewButtonOf('Safran SA')).toHaveFocus()
  })

  it('leaves the list where it is when it moves the focus to the row clicked', async () => {
    await renderTheTable()
    const focus = vi.spyOn(previewButtonOf('Safran SA'), 'focus')

    await userEvent.click(within(rowOf('Safran SA')).getByText('Paris'))

    expect(focus).toHaveBeenCalled()
    expect(focusesThatScroll(focus)).toEqual([])
  })
})

describe('previewing organizations with the keyboard', () => {
  it('previews the next organization with J while the preview is open', async () => {
    const onPreview = await renderTheTable(ACME)

    await userEvent.keyboard('j')

    expect(onPreview).toHaveBeenCalledExactlyOnceWith(safran)
    expect(previewButtonOf('Safran SA')).toHaveFocus()
  })

  it('brings the organization it previews with J into view', async () => {
    await renderTheTable(ACME)
    const focus = vi.spyOn(previewButtonOf('Safran SA'), 'focus')

    await userEvent.keyboard('j')

    expect(focusesThatScroll(focus)).toHaveLength(1)
  })

  it('moves to the next row with J, and previews nothing while the preview is closed', async () => {
    const onPreview = await renderTheTable()

    await userEvent.keyboard('j')

    expect(onPreview).not.toHaveBeenCalled()
    expect(previewButtonOf('Safran SA')).toHaveFocus()
  })

  it('previews the previous organization with the up arrow', async () => {
    const onPreview = await renderTheTable(SAFRAN)
    act(() => previewButtonOf('Safran SA').focus())

    await userEvent.keyboard('{ArrowUp}')

    expect(onPreview).toHaveBeenCalledExactlyOnceWith(acme)
    expect(previewButtonOf('Acme SAS')).toHaveFocus()
  })

  it('stays on the last organization with the down arrow', async () => {
    const onPreview = await renderTheTable(SAFRAN)
    act(() => previewButtonOf('Safran SA').focus())

    await userEvent.keyboard('{ArrowDown}')

    expect(onPreview).not.toHaveBeenCalled()
    expect(previewButtonOf('Safran SA')).toHaveFocus()
  })

  it('previews the active organization with Enter', async () => {
    const { onPreview, onOpen } = await renderTheTableWithItsHandlers()

    await userEvent.keyboard('{Enter}')

    expect(onPreview).toHaveBeenCalledExactlyOnceWith(acme)
    expect(onOpen).not.toHaveBeenCalled()
  })

  it('previews the active organization with Enter while the preview shows another one', async () => {
    const { onPreview, onOpen } = await renderTheTableWithItsHandlers(ACME)

    await userEvent.hover(rowOf('Safran SA'))
    await userEvent.keyboard('{Enter}')

    expect(onPreview).toHaveBeenCalledExactlyOnceWith(safran)
    expect(onOpen).not.toHaveBeenCalled()
  })

  it('opens the card of the organization previewed with Enter', async () => {
    const { onPreview, onOpen } = await renderTheTableWithItsHandlers(SAFRAN)
    act(() => previewButtonOf('Safran SA').focus())

    await userEvent.keyboard('{Enter}')

    expect(onOpen).toHaveBeenCalledExactlyOnceWith(safran)
    expect(onPreview).not.toHaveBeenCalled()
  })

  it('closes the preview with Escape from a link of the table', async () => {
    const { onClose } = await renderTheTableWithItsHandlers(SAFRAN)
    act(() => screen.getByRole('link', { name: 'Safran SA' }).focus())

    await userEvent.keyboard('{Escape}')

    expect(onClose).toHaveBeenCalledOnce()
  })

  it('leaves Escape to the field the member types in', async () => {
    const handlers = { onPreview: vi.fn(), onChoose: vi.fn(), onOpen: vi.fn(), onClose: vi.fn() }
    await renderInARouter(
      <TooltipProvider>
        <input aria-label="Rechercher" />
        <OrganizationsTable
          organizations={[acme, safran]}
          preview={{ previewed: SAFRAN, ...handlers }}
          onGesture={vi.fn<OnGesture>()}
        />
      </TooltipProvider>,
    )
    await userEvent.click(screen.getByRole('textbox', { name: 'Rechercher' }))

    await userEvent.keyboard('{Escape}')

    expect(handlers.onClose).not.toHaveBeenCalled()
  })

  it('names the keys it answers to on the button that answers them', async () => {
    await renderTheTable()

    expect(previewButtonOf('Acme SAS')).toHaveAttribute(
      'aria-keyshortcuts',
      'ArrowDown J ArrowUp K Enter Escape L P A',
    )
  })

  it.each([
    ['l', 'note'],
    ['p', 'plan'],
    ['a', 'toDo'],
  ])('answers %s with the gesture %s on the row the pointer moved over', async (key, gesture) => {
    const { onGesture } = await renderTheTableWithItsHandlers(ACME)

    await userEvent.hover(rowOf('Safran SA'))
    await userEvent.keyboard(key)

    expect(onGesture).toHaveBeenCalledExactlyOnceWith(gesture, safran)
  })
})
