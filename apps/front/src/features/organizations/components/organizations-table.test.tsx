import { act, fireEvent, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { TooltipProvider } from '@/shared/ui/tooltip'
import { renderInARouter } from '@/test/render-in-a-router'
import type { OrganizationInList } from '../queries'
import { type OnGesture, OrganizationsTable, type Preview } from './organizations-table'

const SAFRAN = '0190a1c0-0000-7000-8000-000000000001'
const LOVELACE = '0190a1c0-0000-7000-8000-000000000002'
const ACME = '0190a1c0-0000-7000-8000-000000000003'
const UNLOCATED = 'Non géolocalisée'

const aSummary = (organization: Partial<OrganizationInList>): OrganizationInList => ({
  id: SAFRAN,
  name: 'Safran SA',
  possibleDuplicates: [],
  contacts: 0,
  contactsFound: [],
  tags: { own: [], automatic: [] },
  ...organization,
})

/** A preview that shows no organization. */
const CLOSED: Preview = {
  previewed: null,
  onPreview: () => {},
  onChoose: () => {},
  onOpen: () => {},
  onClose: () => {},
}

/** The table, its preview closed. */
function TheTable({
  organizations,
  onGesture,
  toFollowUp,
}: {
  organizations: OrganizationInList[]
  onGesture: OnGesture
  toFollowUp?: ReadonlySet<string>
}) {
  return (
    <TooltipProvider>
      <OrganizationsTable
        organizations={organizations}
        toFollowUp={toFollowUp}
        preview={CLOSED}
        onGesture={onGesture}
      />
    </TooltipProvider>
  )
}

async function renderTheTable(...organizations: OrganizationInList[]) {
  const onGesture = vi.fn<OnGesture>()
  await renderInARouter(<TheTable organizations={organizations} onGesture={onGesture} />)
  return onGesture
}

const threeOrganizations = () => [
  aSummary({ id: ACME, name: 'Acme SAS' }),
  aSummary({}),
  aSummary({ id: LOVELACE, name: 'Lovelace SA' }),
]

/** The table, whose search then finds only its first organization. */
function TheSearchNarrows({ onGesture }: { onGesture: OnGesture }) {
  const [organizations, setOrganizations] = useState(threeOrganizations)

  return (
    <>
      <button type="button" onClick={() => setOrganizations(organizations.slice(0, 1))}>
        Narrow
      </button>
      <TheTable organizations={organizations} onGesture={onGesture} />
    </>
  )
}

/** A search box, whose first letter makes the table appear. */
function TheListOpensWhileTyping() {
  const [query, setQuery] = useState('')

  return (
    <>
      <input aria-label="Rechercher" value={query} onChange={(event) => setQuery(event.target.value)} />
      {query && <TheTable organizations={threeOrganizations()} onGesture={vi.fn<OnGesture>()} />}
    </>
  )
}

const previewButtonOf = (name: string) =>
  screen.getByRole('button', { name: new RegExp(`^Aperçu d(e |’)${name}$`) })

const rowOf = (name: string) => screen.getByRole('row', { name: new RegExp(name) })

/** The cell of the organization's row under the column's header. */
function cellOf(name: string, header: string) {
  const column = screen.getAllByRole('columnheader').findIndex((each) => each.textContent === header)
  const cell = within(rowOf(name)).getAllByRole('cell')[column]
  if (!cell) throw new Error(`No cell under ${header}`)
  return cell
}

/** A column a computer leaves out while the list is narrower than its columns need. */
const FOLDED_WHEN_NARROW = 'md:@max-[60rem]:hidden'

/** A cell a phone leaves out when it holds nothing. A computer keeps it, or the next cells would move under the wrong columns. */
const LEFT_OUT_WHEN_EMPTY_ON_A_PHONE = 'max-md:empty:hidden'

/** An organization's follow-up before any exchange: nothing planned and nothing to do. */
const NO_FOLLOW_UP = { openToDos: 0, prospectingStatus: 'neverContacted', temperature: 'none' } as const

describe('OrganizationsTable', () => {
  it('shows the organization’s name, linked to its card, with its locality below it', async () => {
    await renderTheTable(aSummary({ postalCode: '75015', city: 'Paris', country: 'FR' }))

    const cell = cellOf('Safran SA', 'Organisation')
    expect(within(cell).getByRole('link', { name: 'Safran SA' })).toHaveAttribute(
      'href',
      `/organizations/${SAFRAN}`,
    )
    expect(cell).toHaveTextContent(/Safran SA75015 Paris, France$/)
  })

  it('heads its columns', async () => {
    await renderTheTable(aSummary({}))

    expect(screen.getAllByRole('columnheader').map((header) => header.textContent)).toEqual([
      'Organisation',
      'Statut',
      'Dernier échange',
      'Prochaine étape',
      'Actions ouvertes',
      'Contacts',
      'Tags',
      'Signalements',
      'Aperçu',
    ])
  })

  it('names the preview button in a tooltip on hover', async () => {
    await renderTheTable(aSummary({}))

    await userEvent.hover(previewButtonOf('Safran SA'))

    expect(await screen.findByRole('tooltip')).toHaveTextContent(/^Aperçu$/)
  })

  it("keeps the preview button a button for the phone's rule, which makes it a touch target", async () => {
    await renderTheTable(aSummary({}))

    expect(previewButtonOf('Safran SA')).toHaveAttribute('data-slot', 'button')
  })

  it('shows no tooltip when the keys bring the focus to the preview button', async () => {
    await renderTheTable(aSummary({}), aSummary({ id: ACME, name: 'Acme SAS' }))

    await userEvent.keyboard('j')

    expect(previewButtonOf('Acme SAS')).toHaveFocus()
    expect(screen.queryByRole('tooltip')).not.toBeInTheDocument()
  })

  it('draws the name in ink, underlined on hover, as the other lists do', async () => {
    await renderTheTable(aSummary({}))

    const name = screen.getByRole('link', { name: 'Safran SA' })
    expect(name).toHaveClass('hover:underline')
    expect(name.className).not.toMatch(/text-(primary|link)/)
  })

  describe('its follow-up', () => {
    it('shows where my account stands with the organization, as the search deduces it', async () => {
      await renderTheTable(aSummary({ followUp: { ...NO_FOLLOW_UP, prospectingStatus: 'inConversation' } }))

      expect(cellOf('Safran SA', 'Statut')).toHaveTextContent(/^En conversation$/)
    })

    it('shows how warm the relation is by a dot beside the name, always visible, in no column of its own', async () => {
      await renderTheTable(aSummary({ followUp: { ...NO_FOLLOW_UP, temperature: 'cold' } }))

      expect(within(cellOf('Safran SA', 'Organisation')).getByRole('img', { name: 'Froid' })).toBeVisible()
      expect(screen.queryByRole('columnheader', { name: 'Température' })).not.toBeInTheDocument()
    })

    it('flags « À relancer » beside the status of an organization to follow up, and only there', async () => {
      const inConversation = { followUp: { ...NO_FOLLOW_UP, prospectingStatus: 'inConversation' as const } }
      await renderInARouter(
        <TheTable
          organizations={[
            aSummary(inConversation),
            aSummary({ ...inConversation, id: ACME, name: 'Acme SAS' }),
          ]}
          onGesture={vi.fn<OnGesture>()}
          toFollowUp={new Set([SAFRAN])}
        />,
      )

      expect(cellOf('Safran SA', 'Statut')).toHaveTextContent(/^En conversation À relancer$/)
      expect(cellOf('Acme SAS', 'Statut')).toHaveTextContent(/^En conversation$/)
    })

    it('names « À relancer » in a tooltip, for the list beside the preview, where the flag keeps only its bell', async () => {
      await renderInARouter(
        <TheTable
          organizations={[aSummary({ followUp: { ...NO_FOLLOW_UP, prospectingStatus: 'inConversation' } })]}
          onGesture={vi.fn<OnGesture>()}
          toFollowUp={new Set([SAFRAN])}
        />,
      )

      await userEvent.hover(within(cellOf('Safran SA', 'Statut')).getByText('À relancer'))

      expect(await screen.findByRole('tooltip')).toHaveTextContent(/^À relancer$/)
    })

    it('shows the last exchange’s channel and its day, with how long ago it was', async () => {
      await renderTheTable(
        aSummary({
          followUp: { ...NO_FOLLOW_UP, lastExchange: { at: '2026-11-11T10:00:00+00:00', channel: 'call' } },
        }),
      )

      const cell = cellOf('Safran SA', 'Dernier échange')
      expect(within(cell).getByText('Appel')).toBeInTheDocument()
      expect(within(cell).getByText('mer. 11 nov.')).toBeInTheDocument()
      expect(within(cell).getByText('il y a 7 jours')).toBeInTheDocument()
    })

    it('shows as the next step the next exchange’s channel and its day, with how far it is', async () => {
      await renderTheTable(
        aSummary({
          followUp: {
            ...NO_FOLLOW_UP,
            nextExchange: { at: '2026-11-29T17:45:00+00:00', channel: 'videoCall' },
          },
        }),
      )

      const cell = cellOf('Safran SA', 'Prochaine étape')
      expect(within(cell).getByText('Visio')).toBeInTheDocument()
      expect(within(cell).getByText('dim. 29 nov.')).toBeInTheDocument()
      expect(within(cell).getByText('dans 11 jours')).toBeInTheDocument()
    })

    it('shows as the next step the next to-do’s day when no exchange is planned', async () => {
      await renderTheTable(
        aSummary({ followUp: { ...NO_FOLLOW_UP, openToDos: 2, nextToDoDueOn: '2026-11-20' } }),
      )

      const cell = cellOf('Safran SA', 'Prochaine étape')
      expect(within(cell).getByText('Action')).toBeInTheDocument()
      expect(within(cell).getByText('ven. 20 nov.')).toBeInTheDocument()
      expect(within(cell).getByText('après-demain')).toBeInTheDocument()
    })

    it('says in red that nothing is planned and nothing is left to do', async () => {
      await renderTheTable(aSummary({ followUp: NO_FOLLOW_UP }))

      const none = within(cellOf('Safran SA', 'Prochaine étape')).getByText('Aucune prochaine étape')
      expect(none).toHaveClass('text-destructive')
    })

    it('counts the open to-dos', async () => {
      await renderTheTable(
        aSummary({ followUp: { ...NO_FOLLOW_UP, openToDos: 2, nextToDoDueOn: '2026-11-20' } }),
      )

      expect(cellOf('Safran SA', 'Actions ouvertes')).toHaveTextContent(/^2$/)
    })

    it('leaves out the contacts and the tags on a computer when the list is narrow, as beside the preview', async () => {
      await renderTheTable(aSummary({ contacts: 3 }))

      expect(screen.getByRole('table').parentElement).toHaveClass('@container')
      for (const header of ['Contacts', 'Tags']) {
        expect(screen.getByRole('columnheader', { name: header })).toHaveClass(FOLDED_WHEN_NARROW)
        expect(cellOf('Safran SA', header)).toHaveClass(FOLDED_WHEN_NARROW)
      }
    })

    it('on a computer, folds an untagged organization’s empty tags cell with its column, so the next values stay under their columns', async () => {
      await renderTheTable(aSummary({ tags: { own: [], automatic: [] } }))

      expect(cellOf('Safran SA', 'Tags')).toHaveClass(FOLDED_WHEN_NARROW, 'max-md:has-[ul:empty]:hidden')
      expect(cellOf('Safran SA', 'Tags')).not.toHaveClass('md:has-[ul:empty]:table-cell')
    })

    it('counts the contacts', async () => {
      await renderTheTable(aSummary({ contacts: 3 }))

      expect(cellOf('Safran SA', 'Contacts')).toHaveTextContent(/^3$/)
    })

    it('says nothing of a follow-up the search does not give, as a tag search', async () => {
      await renderTheTable(aSummary({}))

      for (const header of ['Statut', 'Dernier échange', 'Prochaine étape', 'Actions ouvertes']) {
        expect(cellOf('Safran SA', header)).toBeEmptyDOMElement()
      }
    })

    it('on a computer, keeps an organization’s empty last-exchange cell when it has no exchange, so the next values stay under their columns', async () => {
      await renderTheTable(aSummary({ followUp: NO_FOLLOW_UP }))

      expect(cellOf('Safran SA', 'Dernier échange')).toHaveClass(LEFT_OUT_WHEN_EMPTY_ON_A_PHONE)
      expect(cellOf('Safran SA', 'Dernier échange')).not.toHaveClass('empty:hidden')
    })

    it('on a computer, keeps the empty follow-up cells when the search gives no follow-up, so the next values stay under their columns', async () => {
      await renderTheTable(aSummary({}))

      for (const header of ['Statut', 'Dernier échange', 'Prochaine étape', 'Actions ouvertes']) {
        expect(cellOf('Safran SA', header)).toHaveClass(LEFT_OUT_WHEN_EMPTY_ON_A_PHONE)
        expect(cellOf('Safran SA', header)).not.toHaveClass('empty:hidden')
      }
    })

    it('shows the exchange planned rather than the to-do as the next step', async () => {
      await renderTheTable(
        aSummary({
          followUp: {
            ...NO_FOLLOW_UP,
            openToDos: 1,
            nextToDoDueOn: '2026-11-20',
            nextExchange: { at: '2026-11-29T17:45:00+00:00', channel: 'videoCall' },
          },
        }),
      )

      expect(cellOf('Safran SA', 'Prochaine étape')).toHaveTextContent(/^Visiodim\. 29 nov\. dans 11 jours$/)
    })
  })

  it('shows the organization’s logo in its small size', async () => {
    await renderTheTable(
      aSummary({
        logo: {
          url: 'https://static.test/logo.png',
          smallUrl: 'https://static.test/logo-small.png',
          mediumUrl: 'https://static.test/logo-medium.png',
        },
      }),
    )

    expect(rowOf('Safran SA').querySelector('img')).toHaveAttribute(
      'src',
      'https://static.test/logo-small.png',
    )
  })

  it('flags the organization whose address is not geolocated, not the others', async () => {
    await renderTheTable(
      aSummary({ city: 'Nulle-Part', location: null }),
      aSummary({
        id: LOVELACE,
        name: 'Lovelace SA',
        city: 'Strasbourg',
        location: { latitude: 48.5834, longitude: 7.7456 },
      }),
    )

    expect(rowOf('Safran SA')).toHaveTextContent(UNLOCATED)
    expect(rowOf('Lovelace SA')).not.toHaveTextContent(UNLOCATED)
  })

  it('flags a possible duplicate, with a link to the organization it resembles', async () => {
    await renderTheTable(
      aSummary({
        possibleDuplicates: [
          {
            id: ACME,
            name: 'Acme SAS',
            _links: { self: { href: `/api/organizations/${ACME}`, method: 'GET' } },
          },
        ],
      }),
    )

    const row = rowOf('Safran SA')
    expect(row).toHaveTextContent('Doublon possible : Acme SAS')
    expect(within(row).getByRole('link', { name: 'Acme SAS' })).toHaveAttribute(
      'href',
      `/organizations/${ACME}`,
    )
  })

  it('names each organization it resembles, one after the other', async () => {
    await renderTheTable(
      aSummary({
        possibleDuplicates: [
          {
            id: ACME,
            name: 'Acme SAS',
            _links: { self: { href: `/api/organizations/${ACME}`, method: 'GET' } },
          },
          {
            id: LOVELACE,
            name: 'Lovelace SA',
            _links: { self: { href: `/api/organizations/${LOVELACE}`, method: 'GET' } },
          },
        ],
      }),
    )

    expect(rowOf('Safran SA')).toHaveTextContent('Doublon possible : Acme SAS, Lovelace SA')
  })

  it('shows on its row the tags put by hand on the organization, as chips', async () => {
    await renderTheTable(aSummary({ tags: { own: ['#INDUSTRIE', '#PME'], automatic: [] } }))

    expect(screen.getByRole('columnheader', { name: 'Tags' })).toBeInTheDocument()
    const tags = within(rowOf('Safran SA')).getByRole('list', { name: 'Tags de Safran SA' })
    expect(
      within(tags)
        .getAllByRole('listitem')
        .map((tag) => tag.textContent),
    ).toEqual(['#INDUSTRIE', '#PME'])
  })

  it('folds the automatic tags behind their count, then shows them dimmed after the others', async () => {
    await renderTheTable(
      aSummary({ tags: { own: ['#PME'], automatic: ['#STRASBOURG', '#67', '#GRAND_EST'] } }),
    )
    const tags = () => within(rowOf('Safran SA')).getByRole('list', { name: 'Tags de Safran SA' })
    expect(
      within(tags())
        .getAllByRole('listitem')
        .map((tag) => tag.textContent),
    ).toEqual(['#PME', '+3'])

    await userEvent.click(screen.getByRole('button', { name: 'Voir les 3 tags automatiques' }))

    expect(
      within(tags())
        .getAllByRole('listitem')
        .map((tag) => tag.textContent),
    ).toEqual(['#PME', '#STRASBOURG', '#67', '#GRAND_EST'])
    expect(within(tags()).getByText('#67')).toHaveClass('text-muted-foreground')
    expect(within(tags()).getByText('#PME')).not.toHaveClass('text-muted-foreground')
  })

  it("draws its automatic tags' count as a dashed chip, like the tags it folds, its edge in line with the column", async () => {
    await renderTheTable(aSummary({ tags: { own: [], automatic: ['#STRASBOURG', '#67', '#GRAND_EST'] } }))

    const count = screen.getByRole('button', { name: 'Voir les 3 tags automatiques' })
    expect(count).toHaveAttribute('data-variant', 'outline')
    expect(count).toHaveClass('border-dashed', 'text-muted-foreground')
  })

  it('flags no possible duplicate when the organization resembles none', async () => {
    await renderTheTable(aSummary({}))

    expect(rowOf('Safran SA')).not.toHaveTextContent('Doublon possible')
  })

  it('flags nothing without an address', async () => {
    await renderTheTable(aSummary({ location: null }))

    expect(rowOf('Safran SA')).not.toHaveTextContent(UNLOCATED)
  })

  describe('the focus on opening', () => {
    it('gives the focus to the first row once the list opens, without scrolling', async () => {
      const focus = vi.spyOn(HTMLElement.prototype, 'focus')

      await renderTheTable(...threeOrganizations())

      expect(previewButtonOf('Acme SAS')).toHaveFocus()
      expect(focus.mock.calls).toEqual([[{ preventScroll: true }]])
      focus.mockRestore()
    })

    it('leaves the focus in the field the member types in when the list opens', async () => {
      await renderInARouter(<TheListOpensWhileTyping />)
      await userEvent.type(screen.getByRole('textbox', { name: 'Rechercher' }), 's')

      expect(await screen.findByRole('link', { name: 'Acme SAS' })).toBeInTheDocument()
      expect(screen.getByRole('textbox', { name: 'Rechercher' })).toHaveFocus()
    })
  })

  describe('the gestures on the row', () => {
    it('answers the keys before anything holds the focus', async () => {
      const onGesture = await renderTheTable(...threeOrganizations())

      await userEvent.keyboard('jp')

      expect(onGesture).toHaveBeenCalledExactlyOnceWith(
        'plan',
        expect.objectContaining({ name: 'Safran SA' }),
      )
    })

    it('answers the arrows before anything holds the focus', async () => {
      const onGesture = await renderTheTable(...threeOrganizations())

      await userEvent.keyboard('{ArrowDown}p')

      expect(onGesture).toHaveBeenCalledExactlyOnceWith(
        'plan',
        expect.objectContaining({ name: 'Safran SA' }),
      )
    })

    it('reads no key typed in a field', async () => {
      const onGesture = vi.fn<OnGesture>()
      await renderInARouter(
        <>
          <input aria-label="Rechercher" />
          <TheTable organizations={threeOrganizations()} onGesture={onGesture} />
        </>,
      )

      await userEvent.type(screen.getByRole('textbox', { name: 'Rechercher' }), 'jlpa')

      expect(onGesture).not.toHaveBeenCalled()
      expect(screen.getByRole('textbox', { name: 'Rechercher' })).toHaveValue('jlpa')
    })

    it('reads no key pressed in a dialog over the table', async () => {
      const onGesture = vi.fn<OnGesture>()
      await renderInARouter(
        <>
          <TheTable organizations={threeOrganizations()} onGesture={onGesture} />
          <div data-slot="dialog-content">
            <button type="button">Dans le dialogue</button>
          </div>
        </>,
      )
      act(() => screen.getByRole('button', { name: 'Dans le dialogue' }).focus())

      await userEvent.keyboard('p')

      expect(onGesture).not.toHaveBeenCalled()
    })

    it('gives the focus to the row the pointer moves over, whose gestures the keys then start', async () => {
      const onGesture = await renderTheTable(...threeOrganizations())

      await userEvent.hover(rowOf('Lovelace SA'))
      await userEvent.keyboard('p')

      expect(previewButtonOf('Lovelace SA')).toHaveFocus()
      expect(onGesture).toHaveBeenCalledExactlyOnceWith(
        'plan',
        expect.objectContaining({ name: 'Lovelace SA' }),
      )
    })

    it('leaves the focus in the field the member types in, and activates the row the pointer moves over', async () => {
      await renderInARouter(
        <>
          <input aria-label="Rechercher" />
          <TheTable organizations={threeOrganizations()} onGesture={vi.fn<OnGesture>()} />
        </>,
      )
      await userEvent.click(screen.getByRole('textbox', { name: 'Rechercher' }))

      await userEvent.hover(rowOf('Lovelace SA'))

      expect(screen.getByRole('textbox', { name: 'Rechercher' })).toHaveFocus()
      expect(rowOf('Lovelace SA')).toHaveAttribute('data-active', 'true')
    })

    it('plans an exchange with the row reached by the arrows', async () => {
      const onGesture = await renderTheTable(...threeOrganizations())

      await userEvent.keyboard('{ArrowDown}p')

      expect(onGesture).toHaveBeenCalledExactlyOnceWith(
        'plan',
        expect.objectContaining({ name: 'Safran SA' }),
      )
    })

    it.each([
      ['l', 'note'],
      ['a', 'toDo'],
    ])('answers %s with the gesture %s on the active row', async (key, gesture) => {
      const onGesture = await renderTheTable(...threeOrganizations())

      await userEvent.keyboard(`{ArrowDown}${key}`)

      expect(onGesture).toHaveBeenCalledExactlyOnceWith(
        gesture,
        expect.objectContaining({ name: 'Safran SA' }),
      )
    })

    it('offers no gesture button on its rows: the preview offers them', async () => {
      await renderTheTable(...threeOrganizations())

      await userEvent.hover(rowOf('Safran SA'))

      expect(
        within(rowOf('Safran SA'))
          .queryAllByRole('button')
          .map((button) => button.textContent),
      ).toEqual([''])
    })

    it('keeps a single row in the tab order, the active one, then its preview button', async () => {
      await renderTheTable(...threeOrganizations())

      await userEvent.keyboard('{ArrowDown}')
      act(() => previewButtonOf('Safran SA').blur())
      await userEvent.tab()
      expect(screen.getByRole('link', { name: 'Safran SA' })).toHaveFocus()

      await userEvent.tab()
      expect(previewButtonOf('Safran SA')).toHaveFocus()
    })

    it.each(['ArrowDown', 'p'])('keeps %s from scrolling the page or typing elsewhere', async (key) => {
      await renderTheTable(...threeOrganizations())

      const handled = fireEvent.keyDown(previewButtonOf('Acme SAS'), { key })

      expect(handled).toBe(false)
    })

    it.each(['ArrowDown', 'ArrowUp', 'Enter'])(
      'leaves %s to another control that holds the focus',
      async (key) => {
        await renderInARouter(
          <>
            <button type="button">Charger plus</button>
            <TheTable organizations={threeOrganizations()} onGesture={vi.fn<OnGesture>()} />
          </>,
        )
        const button = screen.getByRole('button', { name: 'Charger plus' })
        act(() => button.focus())

        const handled = fireEvent.keyDown(button, { key })

        expect(handled).toBe(true)
        expect(button).toHaveFocus()
      },
    )

    it('answers its letters while another control holds the focus', async () => {
      const onGesture = vi.fn<OnGesture>()
      await renderInARouter(
        <>
          <button type="button">Charger plus</button>
          <TheTable organizations={threeOrganizations()} onGesture={onGesture} />
        </>,
      )
      act(() => screen.getByRole('button', { name: 'Charger plus' }).focus())

      await userEvent.keyboard('jp')

      expect(onGesture).toHaveBeenCalledExactlyOnceWith(
        'plan',
        expect.objectContaining({ name: 'Safran SA' }),
      )
    })

    it('leaves the other keys to the browser', async () => {
      await renderTheTable(...threeOrganizations())

      const handled = fireEvent.keyDown(previewButtonOf('Acme SAS'), { key: 'x' })

      expect(handled).toBe(true)
    })

    it('keeps a row active when the search finds fewer organizations', async () => {
      const onGesture = vi.fn<OnGesture>()
      await renderInARouter(<TheSearchNarrows onGesture={onGesture} />)

      await userEvent.hover(rowOf('Lovelace SA'))
      await userEvent.click(screen.getByRole('button', { name: 'Narrow' }))
      await userEvent.keyboard('p')

      expect(onGesture).toHaveBeenCalledExactlyOnceWith('plan', expect.objectContaining({ name: 'Acme SAS' }))
    })

    it.each(['Control', 'Meta', 'Alt'])('leaves a key pressed with %s to the browser', async (modifier) => {
      const onGesture = await renderTheTable(...threeOrganizations())

      await userEvent.keyboard(`{${modifier}>}a{/${modifier}}`)

      expect(onGesture).not.toHaveBeenCalled()
    })

    it.each([
      ['up from the first row', '{ArrowUp}k', 'Acme SAS'],
      ['down from the last row', '{ArrowDown}{ArrowDown}{ArrowDown}j', 'Lovelace SA'],
    ])('stays on its row when the keys go %s', async (_where, keys, name) => {
      const onGesture = await renderTheTable(...threeOrganizations())

      await userEvent.keyboard(`${keys}p`)

      expect(previewButtonOf(name)).toHaveFocus()
      expect(onGesture).toHaveBeenCalledExactlyOnceWith('plan', expect.objectContaining({ name }))
    })

    it('leaves a row’s possible duplicates out of the tab order until the row is active', async () => {
      const lovelace = {
        id: LOVELACE,
        name: 'Lovelace SA',
        _links: { self: { href: `/api/organizations/${LOVELACE}`, method: 'GET' } },
      }
      await renderTheTable(
        aSummary({ id: ACME, name: 'Acme SAS' }),
        aSummary({ possibleDuplicates: [lovelace] }),
      )
      const duplicate = within(rowOf('Safran SA')).getByRole('link', { name: 'Lovelace SA' })
      expect(duplicate).toHaveAttribute('tabindex', '-1')

      await userEvent.hover(rowOf('Safran SA'))

      expect(duplicate).toHaveAttribute('tabindex', '0')
    })

    it('answers the keys in capitals too, as the buttons show them', async () => {
      const onGesture = await renderTheTable(...threeOrganizations())

      await userEvent.keyboard('JP')

      expect(onGesture).toHaveBeenCalledExactlyOnceWith(
        'plan',
        expect.objectContaining({ name: 'Safran SA' }),
      )
    })

    it('moves down with J and up with K as well', async () => {
      const onGesture = await renderTheTable(...threeOrganizations())

      await userEvent.keyboard('jjkp')

      expect(onGesture).toHaveBeenCalledExactlyOnceWith(
        'plan',
        expect.objectContaining({ name: 'Safran SA' }),
      )
    })

    it('goes back up with the up arrow', async () => {
      const onGesture = await renderTheTable(...threeOrganizations())

      await userEvent.keyboard('{ArrowDown}{ArrowDown}{ArrowUp}p')

      expect(onGesture).toHaveBeenCalledExactlyOnceWith(
        'plan',
        expect.objectContaining({ name: 'Safran SA' }),
      )
    })
  })
})
