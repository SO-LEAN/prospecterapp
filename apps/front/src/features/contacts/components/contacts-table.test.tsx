import { act, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { tileOf } from '@/shared/lib/tile'
import { TooltipProvider } from '@/shared/ui/tooltip'
import { renderInARouter } from '@/test/render-in-a-router'
import type { ContactInList, OrganizationOfContact } from '../queries'
import { ContactsTable, type OnContactGesture } from './contacts-table'

const NICOLAS = '0190a1c0-0000-7000-8000-000000000007'
const SAFRAN = '0190a1c0-0000-7000-8000-000000000101'

const nicolas: ContactInList = {
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: NICOLAS,
  name: { firstName: 'Nicolas', lastName: 'Bonnet' },
  title: 'mr',
  jobTitle: 'Engineering Manager',
  contactDetails: { email: 'n.bonnet@safran.test', phoneNumber: '+33 6 12 00 00 00', links: [] },
  masked: false,
  organizations: [
    {
      id: SAFRAN,
      name: 'Safran SA',
      _links: { self: { href: `/api/organizations/${SAFRAN}`, method: 'GET' } },
    },
  ],
  tags: {
    own: ['#DECISION_MAKER'],
    inherited: [{ name: '#INDUSTRIE', from: [SAFRAN], geographic: false }],
    automatic: ['#EMAIL'],
    toAttach: false,
  },
  _links: { self: { href: `/api/contacts/${NICOLAS}`, method: 'GET' } },
}

async function renderTheTable(contacts: ContactInList[]) {
  await renderInARouter(
    <TooltipProvider>
      <ContactsTable
        contacts={contacts}
        preview={{
          previewed: null,
          onPreview: vi.fn(),
          onChoose: vi.fn(),
          onOpen: vi.fn(),
          onClose: vi.fn(),
        }}
        onGesture={vi.fn<OnContactGesture>()}
      />
    </TooltipProvider>,
  )
}

describe('the contacts as a table', () => {
  it('heads its columns', async () => {
    await renderTheTable([nicolas])

    expect(screen.getAllByRole('columnheader').map((header) => header.textContent)).toEqual([
      'Contact',
      'Organisation',
      'Dernier échange',
      'Tags',
      'Joindre',
      'Aperçu',
    ])
  })

  it('shows on each row the avatar, the name, the job title, the organization, the tags and how to reach', async () => {
    await renderTheTable([nicolas])

    const [contact, organization, , tags, reach] = within(
      screen.getAllByRole('row')[1] as HTMLElement,
    ).getAllByRole('cell')
    expect(within(contact as HTMLElement).getByText('NB')).toBeInTheDocument()
    expect(within(contact as HTMLElement).getByRole('link', { name: 'Nicolas Bonnet' })).toHaveAttribute(
      'href',
      `/contacts/${NICOLAS}`,
    )
    expect(within(contact as HTMLElement).getByRole('img', { name: 'Monsieur' })).toBeInTheDocument()
    expect(contact).toHaveTextContent('Engineering Manager')
    const organizations = within(organization as HTMLElement).getByRole('list', {
      name: 'Organisations de Nicolas Bonnet',
    })
    expect(within(organizations).getByRole('link', { name: 'Safran SA' })).toHaveAttribute(
      'href',
      `/organizations/${SAFRAN}`,
    )
    expect(within(tags as HTMLElement).getByRole('link', { name: '#DECISION_MAKER' })).toBeInTheDocument()
    expect(within(tags as HTMLElement).getByRole('link', { name: '#INDUSTRIE' })).toHaveAccessibleDescription(
      'Hérité de Safran SA',
    )
    expect(
      within(tags as HTMLElement).getByRole('button', { name: 'Voir le tag automatique' }),
    ).toBeInTheDocument()
    expect(
      within(reach as HTMLElement).getByRole('link', { name: 'Appeler Nicolas Bonnet' }),
    ).toBeInTheDocument()
  })

  it('shows the last exchange’s channel and its day, with how long ago it was', async () => {
    await renderTheTable([{ ...nicolas, lastExchange: { at: '2026-11-11T10:00:00+00:00', channel: 'call' } }])

    const lastExchange = within(screen.getAllByRole('row')[1] as HTMLElement).getAllByRole(
      'cell',
    )[2] as HTMLElement
    expect(within(lastExchange).getByText('Appel')).toBeInTheDocument()
    expect(within(lastExchange).getByText('mer. 11 nov.')).toBeInTheDocument()
    expect(within(lastExchange).getByText('il y a 7 jours')).toBeInTheDocument()
  })

  it('shows how warm the relation is with each contact by a dot beside the name, in no column of its own', async () => {
    await renderTheTable([{ ...nicolas, temperature: 'warm' }])

    expect(
      within(
        within(screen.getAllByRole('row')[1] as HTMLElement).getAllByRole('cell')[0] as HTMLElement,
      ).getByRole('img', { name: 'Chaud' }),
    ).toBeVisible()
    expect(screen.queryByRole('columnheader', { name: 'Température' })).not.toBeInTheDocument()
  })

  it('says « Aucun échange » for a contact with whom none was done or missed', async () => {
    await renderTheTable([nicolas])

    expect(within(screen.getAllByRole('row')[1] as HTMLElement).getAllByRole('cell')[2]).toHaveTextContent(
      'Aucun échange',
    )
  })

  it('marks a contact to attach that a colleague holds, by the colleague’s name', async () => {
    await renderTheTable([
      {
        ...nicolas,
        heldBy: { name: { firstName: 'Camille', lastName: 'Martin' }, email: 'camille@babbage.test' },
      },
    ])

    const [contact] = within(screen.getAllByRole('row')[1] as HTMLElement).getAllByRole('cell')
    expect(contact).toHaveTextContent('À rattacher · détenu par Camille Martin')
  })

  it('explains on hover why the contact waits for their holder', async () => {
    await renderTheTable([{ ...nicolas, heldBy: { name: {}, email: 'camille@babbage.test' } }])

    expect(screen.getByText('À rattacher · détenu par camille@babbage.test')).toHaveAttribute(
      'title',
      'Seul le membre qui a rendez-vous avec ce contact s’en occupe jusqu’à son rattachement.',
    )
  })

  it('names a colleague without a name by their email', async () => {
    await renderTheTable([{ ...nicolas, heldBy: { name: {}, email: 'camille@babbage.test' } }])

    expect(screen.getByText('À rattacher · détenu par camille@babbage.test')).toBeInTheDocument()
  })

  it('names a colleague no longer known as another member', async () => {
    await renderTheTable([{ ...nicolas, heldBy: { name: {}, email: null } }])

    expect(screen.getByText('À rattacher · détenu par un autre membre')).toBeInTheDocument()
  })

  it('marks no contact that nobody else holds', async () => {
    await renderTheTable([{ ...nicolas, heldBy: null }])

    expect(screen.queryByText(/À rattacher/)).not.toBeInTheDocument()
  })

  it("shows each organization's initials on its tile before its name, when it has no logo", async () => {
    await renderTheTable([nicolas])

    const organizations = screen.getByRole('list', { name: 'Organisations de Nicolas Bonnet' })
    expect(within(organizations).getByText('SS').parentElement).toHaveClass(...tileOf(SAFRAN).split(' '))
  })

  it("shows each organization's logo before its name", async () => {
    const logo = {
      url: 'https://static.test/organizations/safran.png',
      smallUrl: 'https://static.test/small/organizations/safran.png',
      mediumUrl: 'https://static.test/medium/organizations/safran.png',
    }
    const [safran] = nicolas.organizations
    await renderTheTable([{ ...nicolas, organizations: [{ ...(safran as OrganizationOfContact), logo }] }])

    const organizations = screen.getByRole('list', { name: 'Organisations de Nicolas Bonnet' })
    const item = within(organizations).getByRole('listitem')
    expect(item.querySelector('img')).toHaveAttribute('src', logo.smallUrl)
    expect(within(item).queryByText('SS')).not.toBeInTheDocument()
  })

  it("shows the contact's picture in place of their initials", async () => {
    const picture = {
      url: 'https://static.test/persons/nicolas.png',
      smallUrl: 'https://static.test/small/persons/nicolas.png',
      mediumUrl: 'https://static.test/medium/persons/nicolas.png',
    }
    await renderTheTable([{ ...nicolas, picture }])

    expect(document.querySelector(`img[src="${picture.smallUrl}"]`)).toBeInTheDocument()
    expect(screen.queryByText('NB')).not.toBeInTheDocument()
  })

  it('says a contact read masked is masked, and offers no way to reach them', async () => {
    await renderTheTable([
      {
        ...nicolas,
        jobTitle: '********',
        contactDetails: { email: '********', phoneNumber: '********', links: [] },
        masked: true,
      },
    ])

    const reach = within(screen.getAllByRole('row')[1] as HTMLElement).getAllByRole('cell')[4] as HTMLElement
    expect(reach).toHaveTextContent('Données masquées')
    expect(within(reach).queryByRole('link')).not.toBeInTheDocument()
  })

  it('gives the preview button a column of its own, after « Joindre », whatever the length of the name', async () => {
    await renderTheTable([nicolas])

    const cells = within(screen.getAllByRole('row')[1] as HTMLElement).getAllByRole('cell')
    expect(cells).toHaveLength(6)
    expect(
      within(cells[5] as HTMLElement).getByRole('button', { name: 'Aperçu de Nicolas Bonnet' }),
    ).toBeInTheDocument()
  })

  it('names the preview button in a tooltip on hover', async () => {
    await renderTheTable([nicolas])

    await userEvent.hover(screen.getByRole('button', { name: 'Aperçu de Nicolas Bonnet' }))

    expect(await screen.findByRole('tooltip')).toHaveTextContent(/^Aperçu$/)
  })

  it("keeps the preview button a button for the phone's rule, which makes it a touch target", async () => {
    await renderTheTable([nicolas])

    expect(screen.getByRole('button', { name: 'Aperçu de Nicolas Bonnet' })).toHaveAttribute(
      'data-slot',
      'button',
    )
  })

  it('shows no tooltip when the keys bring the focus to the preview button', async () => {
    await renderTheTable([nicolas])

    act(() => screen.getByRole('button', { name: 'Aperçu de Nicolas Bonnet' }).focus())

    expect(screen.queryByRole('tooltip')).not.toBeInTheDocument()
  })

  it('draws the name in ink, underlined on hover, as the other lists do', async () => {
    await renderTheTable([nicolas])

    const name = screen.getByRole('link', { name: 'Nicolas Bonnet' })
    expect(name).toHaveClass('hover:underline')
    expect(name.className).not.toMatch(/text-(primary|link)/)
  })

  it('gives the focus to the first row once the list opens, without scrolling', async () => {
    const focus = vi.spyOn(HTMLElement.prototype, 'focus')

    await renderTheTable([nicolas, { ...nicolas, id: '0190a1c0-0000-7000-8000-000000000008' }])

    expect(screen.getAllByRole('button', { name: 'Aperçu de Nicolas Bonnet' })[0]).toHaveFocus()
    expect(focus.mock.calls).toEqual([[{ preventScroll: true }]])
    focus.mockRestore()
  })

  it('names a contact without a name as such', async () => {
    await renderTheTable([{ ...nicolas, name: { firstName: null, lastName: null } }])

    expect(screen.getByRole('link', { name: 'Contact sans nom' })).toBeInTheDocument()
  })
})
