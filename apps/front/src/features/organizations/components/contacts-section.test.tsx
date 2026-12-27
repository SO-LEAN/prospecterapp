import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { contactQuery, organizationsOfContactQuery } from '@/features/contacts/queries'
import { tileOf } from '@/shared/lib/tile'
import { renderInARouter } from '@/test/render-in-a-router'
import {
  type Organization,
  type OrganizationContact,
  organizationContactsQuery,
  organizationQuery,
} from '../queries'
import { ContactsSection } from './contacts-section'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const QA_CONTACTS = '0190a1c0-0000-7000-8000-000000000001'
const ADA = '0190a1c0-0000-7000-8000-000000000002'
const GRACE = '0190a1c0-0000-7000-8000-000000000003'

const qaContacts: Organization = {
  id: QA_CONTACTS,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  revision: 1,
  name: 'QA contacts',
  legalIdentity: { corporateName: 'QA contacts' },
  contactDetails: { links: [] },
  contactIds: [],
  possibleDuplicates: [],
  createdByAnAI: false,
  createdAt: '2026-11-16T09:00:00+00:00',
  modifiedAt: '2026-11-16T09:00:00+00:00',
  _links: {
    self: { href: `/api/organizations/${QA_CONTACTS}`, method: 'GET' },
    addContact: { href: `/api/organizations/${QA_CONTACTS}/contacts`, method: 'POST' },
  },
}

const ada = {
  id: ADA,
  revision: 1,
  possibleDuplicates: [],
  createdByAnAI: false,
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  title: 'x' as const,
  jobTitle: null,
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: { self: { href: `/api/contacts/${ADA}`, method: 'GET' } },
}

const adaAttached: OrganizationContact = {
  ...ada,
  _links: {
    self: { href: `/api/contacts/${ADA}`, method: 'GET' },
    removeFromOrganization: { href: `/api/organizations/${QA_CONTACTS}/contacts/${ADA}`, method: 'DELETE' },
  },
}

/** The reaction that attaches the contact to the organization runs once the organization has been read this many times. */
function givenTheApiCollectsAdaAndAttachesHerAfter(readings: number) {
  let contactsRead = 0
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const path = new URL(request.url).pathname
    if (request.method === 'POST' && path === '/api/contacts') {
      return Response.json(ada, { status: 201 })
    }
    if (path === `/api/organizations/${QA_CONTACTS}/contacts`) {
      contactsRead += 1
      return Response.json({ items: contactsRead > readings ? [adaAttached] : [] })
    }
    if (path === `/api/organizations/${QA_CONTACTS}`) {
      return Response.json(qaContacts)
    }
    if (path === '/api/contacts') {
      return Response.json(theContactsListOffering(true))
    }
    return Response.json({ items: [] })
  })
}

/** The account's contacts list, which offers to collect one to a member with the right. */
const theContactsListOffering = (collect: boolean) => ({
  items: [],
  _links: {
    self: { href: '/api/contacts', method: 'GET' },
    ...(collect && { collect: { href: '/api/contacts', method: 'POST' } }),
  },
})

/** The API serves the contacts list, offering or not to collect one. Only the list unsearched offers it. */
function givenTheContactsList(collect: boolean) {
  theApi.mockImplementation(async (input) =>
    Response.json(theContactsListOffering(collect && !new URL((input as Request).url).searchParams.get('q'))),
  )
}

async function collectAda(user: ReturnType<typeof userEvent.setup>) {
  await user.click(screen.getByRole('button', { name: /Modifier.*Contacts/ }))
  await user.click(screen.getByRole('button', { name: 'Nouveau contact' }))
  await user.type(screen.getByLabelText('Prénom'), 'Ada')
  await user.type(screen.getByLabelText('Nom'), 'Lovelace')
  await user.click(screen.getByRole('button', { name: 'Enregistrer le contact' }))
}

async function renderTheContactsOf(organization: Organization, contacts: OrganizationContact[] = []) {
  const queryClient = new QueryClient()
  queryClient.setQueryData(organizationQuery(organization.id).queryKey, organization)
  queryClient.setQueryData(organizationContactsQuery(organization.id).queryKey, { items: contacts })
  queryClient.setQueryData(contactQuery(ADA).queryKey, ada)
  queryClient.setQueryData(organizationsOfContactQuery(ADA).queryKey, { items: [] })
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <ContactsSection organization={organization} />
    </QueryClientProvider>,
  )
  return { queryClient, user: userEvent.setup({ advanceTimers: vi.advanceTimersByTime }) }
}

/** The organization's contacts stay unread: the API never answers. */
async function renderTheContactsStillUnreadOf(organization: Organization) {
  theApi.mockImplementation(() => new Promise<Response>(() => {}))
  const queryClient = new QueryClient()
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <ContactsSection organization={organization} />
    </QueryClientProvider>,
  )
}

afterEach(() => {
  vi.useRealTimers()
  theApi.mockReset()
})

describe('ContactsSection', () => {
  it('holds one placeholder per contact the organization lists until its contacts are read', async () => {
    await renderTheContactsStillUnreadOf({ ...qaContacts, contactIds: [ADA, GRACE] })

    const contacts = screen.getByRole('list', { name: 'Contacts' })
    expect(contacts).toHaveAttribute('aria-busy', 'true')
    expect(within(contacts).getAllByRole('listitem').map(skeletonLinesIn)).toEqual([2, 2])
    expect(within(contacts).queryByRole('link')).not.toBeInTheDocument()
  })

  it('holds only the line saying there is no contact for an organization that lists none', async () => {
    await renderTheContactsStillUnreadOf({ ...qaContacts, contactIds: [] })

    const contacts = screen.getByRole('list', { name: 'Contacts' })
    expect(contacts).toHaveAttribute('aria-busy', 'true')
    expect(within(contacts).getAllByRole('listitem').map(skeletonLinesIn)).toEqual([1])
  })

  it('says there is no contact in place of its placeholder once the contacts are read', async () => {
    await renderTheContactsOf({ ...qaContacts, contactIds: [] })

    expect(screen.getByText('Aucun contact rattaché.')).toBeInTheDocument()
    expect(screen.queryByRole('list', { name: 'Contacts' })).not.toBeInTheDocument()
  })

  it('shows the contacts in place of their placeholders once they are read', async () => {
    await renderTheContactsOf({ ...qaContacts, contactIds: [ADA] }, [adaAttached])

    const contacts = screen.getByRole('list', { name: 'Contacts' })
    expect(contacts).not.toHaveAttribute('aria-busy')
    expect(
      within(contacts)
        .getAllByRole('listitem')
        .map((contact) => within(contact).getByRole('link').textContent),
    ).toEqual(['Ada Lovelace'])
  })

  it('shows each contact’s initials on their tile before their name, without a picture', async () => {
    await renderTheContactsOf({ ...qaContacts, contactIds: [ADA] }, [adaAttached])

    expect(within(screen.getByRole('listitem')).getByText('AL')).toHaveClass(...tileOf(ADA).split(' '))
  })

  it('shows each contact’s picture in place of their initials', async () => {
    const picture = {
      url: 'https://static.test/persons/ada.png',
      smallUrl: 'https://static.test/small/persons/ada.png',
      mediumUrl: 'https://static.test/medium/persons/ada.png',
    }
    await renderTheContactsOf({ ...qaContacts, contactIds: [ADA] }, [{ ...adaAttached, picture }])

    const contact = screen.getByRole('listitem')
    expect(contact.querySelector('img')).toHaveAttribute('src', picture.smallUrl)
    expect(within(contact).queryByText('AL')).not.toBeInTheDocument()
  })

  it('links each contact read to its card', async () => {
    await renderTheContactsOf({ ...qaContacts, contactIds: [ADA] }, [adaAttached])

    expect(screen.getByRole('link', { name: 'Ada Lovelace' })).toHaveAttribute('href', `/contacts/${ADA}`)
  })

  it('names a contact read without a name as a contact without a name', async () => {
    await renderTheContactsOf({ ...qaContacts, contactIds: [ADA] }, [{ ...adaAttached, name: {} }])

    expect(screen.getByRole('link', { name: 'Contact sans nom' })).toBeInTheDocument()
  })

  it('joins the job title and the e-mail of a contact read on one line under its name', async () => {
    const reachable = {
      ...adaAttached,
      jobTitle: 'Analyste',
      contactDetails: { ...adaAttached.contactDetails, email: 'ada@example.com' },
    }
    await renderTheContactsOf({ ...qaContacts, contactIds: [ADA] }, [reachable])

    expect(linesUnderTheNameOf(screen.getByRole('listitem'))).toEqual(['Analyste · ada@example.com'])
  })

  it('shows only the job title under the name of a contact read without e-mail', async () => {
    await renderTheContactsOf({ ...qaContacts, contactIds: [ADA] }, [
      { ...adaAttached, jobTitle: 'Analyste' },
    ])

    expect(linesUnderTheNameOf(screen.getByRole('listitem'))).toEqual(['Analyste'])
  })

  it('shows only the e-mail under the name of a contact read without job title', async () => {
    const reachable = {
      ...adaAttached,
      contactDetails: { ...adaAttached.contactDetails, email: 'ada@example.com' },
    }
    await renderTheContactsOf({ ...qaContacts, contactIds: [ADA] }, [reachable])

    expect(linesUnderTheNameOf(screen.getByRole('listitem'))).toEqual(['ada@example.com'])
  })

  it('keeps an empty line under the name of a contact read without job title or e-mail', async () => {
    await renderTheContactsOf({ ...qaContacts, contactIds: [ADA] }, [adaAttached])

    expect(linesUnderTheNameOf(screen.getByRole('listitem'))).toEqual([''])
  })

  it('marks a masked contact read as masked', async () => {
    await renderTheContactsOf({ ...qaContacts, contactIds: [ADA] }, [{ ...adaAttached, masked: true }])

    expect(screen.getByRole('listitem')).toHaveTextContent('Ada LovelaceMasqué')
  })

  it('shows the new contact as soon as it is saved, without waiting for the reaction attaching it', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheApiCollectsAdaAndAttachesHerAfter(Number.POSITIVE_INFINITY)
    const { user } = await renderTheContactsOf(qaContacts)

    await collectAda(user)
    await act(() => vi.advanceTimersByTimeAsync(3_000))

    expect(screen.getByRole('link', { name: 'Ada Lovelace' })).toBeInTheDocument()
    expect(screen.queryByText('Aucun contact rattaché.')).not.toBeInTheDocument()
  })

  it('offers what the attachment of the new contact allows once the reaction attached it, however late', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheApiCollectsAdaAndAttachesHerAfter(3)
    const { queryClient, user } = await renderTheContactsOf(qaContacts)

    await collectAda(user)
    expect(
      screen.queryByRole('button', { name: 'Retirer Ada Lovelace des contacts' }),
    ).not.toBeInTheDocument()
    await act(() => vi.advanceTimersByTimeAsync(20_000))

    expect(screen.getByRole('link', { name: 'Ada Lovelace' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Retirer Ada Lovelace des contacts' })).toBeInTheDocument()
    expect(queryClient.getQueryState(organizationQuery(QA_CONTACTS).queryKey)?.isInvalidated).toBe(true)
    expect(queryClient.getQueryState(contactQuery(ADA).queryKey)?.isInvalidated).toBe(true)
    expect(queryClient.getQueryState(organizationsOfContactQuery(ADA).queryKey)?.isInvalidated).toBe(true)
  })

  it('offers no new contact when the contacts list does not offer to collect one', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheContactsList(false)
    const { user } = await renderTheContactsOf(qaContacts)

    await user.click(screen.getByRole('button', { name: /Modifier.*Contacts/ }))

    expect(
      await screen.findByRole('searchbox', { name: 'Rechercher un de mes contacts…' }),
    ).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Nouveau contact' })).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Contact existant' })).toHaveAttribute('aria-pressed', 'true')
  })

  it('offers only a new contact when the organization does not offer to attach an existing one', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheContactsList(true)
    const { user } = await renderTheContactsOf({ ...qaContacts, _links: { self: qaContacts._links.self } })

    await user.click(await screen.findByRole('button', { name: /Modifier.*Contacts/ }))

    expect(await screen.findByLabelText('Prénom')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Contact existant' })).not.toBeInTheDocument()
  })

  it('offers a new contact once the contacts list answers, after the editor opened', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    let answerTheContactsList = () => {}
    const theContactsListAnswered = new Promise<void>((answer) => {
      answerTheContactsList = answer
    })
    theApi.mockImplementation(async () => {
      await theContactsListAnswered
      return Response.json(theContactsListOffering(true))
    })
    const { user } = await renderTheContactsOf(qaContacts)

    await user.click(screen.getByRole('button', { name: /Modifier.*Contacts/ }))
    answerTheContactsList()

    expect(await screen.findByLabelText('Prénom')).toBeInTheDocument()
    expect(theApi.mock.calls.map(([request]) => new URL((request as Request).url).search)).toContain('?q=')
  })

  it('offers a new contact first, then an existing one on its button', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheContactsList(true)
    const { user } = await renderTheContactsOf(qaContacts)
    await user.click(screen.getByRole('button', { name: /Modifier.*Contacts/ }))
    const aNewOne = await screen.findByRole('button', { name: 'Nouveau contact' })
    const anExistingOne = screen.getByRole('button', { name: 'Contact existant' })
    expect([aNewOne, anExistingOne].map(pressedAndShaped)).toEqual([
      ['true', 'secondary'],
      ['false', 'ghost'],
    ])

    await user.click(anExistingOne)

    expect(screen.getByRole('searchbox', { name: 'Rechercher un de mes contacts…' })).toBeInTheDocument()
    expect([aNewOne, anExistingOne].map(pressedAndShaped)).toEqual([
      ['false', 'ghost'],
      ['true', 'secondary'],
    ])
    await user.click(aNewOne)
    expect(screen.getByLabelText('Prénom')).toBeInTheDocument()
  })

  it('opens the new contact in a dialog wide enough to read a long e-mail whole, out of the narrow rail', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheContactsList(true)
    const { user } = await renderTheContactsOf(qaContacts)

    await user.click(screen.getByRole('button', { name: /Modifier.*Contacts/ }))

    const adding = await screen.findByRole('dialog', { name: 'Ajouter un contact' })
    expect(adding).toHaveClass('sm:max-w-3xl')
    expect(adding).toHaveAccessibleDescription(
      'Un nouveau contact, ou l’un de vos contacts qui travaille déjà ailleurs.',
    )
    expect(within(adding).getByLabelText('Prénom')).toBeInTheDocument()
  })

  it('closes the new contact’s dialog on Escape, and offers to change the contacts again', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheContactsList(true)
    const { user } = await renderTheContactsOf(qaContacts)
    await user.click(screen.getByRole('button', { name: /Modifier.*Contacts/ }))
    await screen.findByRole('dialog', { name: 'Ajouter un contact' })

    await user.keyboard('{Escape}')

    await waitFor(() =>
      expect(screen.queryByRole('dialog', { name: 'Ajouter un contact' })).not.toBeInTheDocument(),
    )
    expect(screen.getByRole('button', { name: /Modifier.*Contacts/ })).toBeInTheDocument()
  })

  it('opens on a new contact with the cursor in its first name', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheContactsList(true)
    const { user } = await renderTheContactsOf(qaContacts)

    await user.click(screen.getByRole('button', { name: /Modifier.*Contacts/ }))

    expect(await screen.findByLabelText('Prénom')).toHaveFocus()
  })

  it('puts the cursor in the search of my contacts on an existing contact', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheContactsList(true)
    const { user } = await renderTheContactsOf(qaContacts)
    await user.click(screen.getByRole('button', { name: /Modifier.*Contacts/ }))

    await user.click(await screen.findByRole('button', { name: 'Contact existant' }))

    expect(screen.getByRole('searchbox', { name: 'Rechercher un de mes contacts…' })).toHaveFocus()
  })

  it('removes a contact from the organization where their link points, once confirmed', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    const commands: string[] = []
    theApi.mockImplementation(async (input) => {
      const request = input as Request
      const path = new URL(request.url).pathname
      if (request.method !== 'GET') {
        commands.push(`${request.method} ${path}`)
        return new Response(null, { status: 204 })
      }
      return path === `/api/organizations/${QA_CONTACTS}/contacts`
        ? Response.json({ items: [adaAttached] })
        : Response.json(theContactsListOffering(false))
    })
    const { user } = await renderTheContactsOf(qaContacts, [adaAttached])

    await user.click(screen.getByRole('button', { name: 'Retirer Ada Lovelace des contacts' }))
    await user.click(await screen.findByRole('button', { name: 'Retirer' }))

    await waitFor(() =>
      expect(commands).toEqual([`DELETE /api/organizations/${QA_CONTACTS}/contacts/${ADA}`]),
    )
  })

  it('adds one of my contacts to the organization where its link points', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    const added: Array<{ method: string; path: string; body: unknown }> = []
    theApi.mockImplementation(async (input) => {
      const request = input as Request
      const path = new URL(request.url).pathname
      if (request.method === 'POST') {
        added.push({ method: request.method, path, body: await request.json() })
        return new Response(null, { status: 204 })
      }
      return path === '/api/contacts'
        ? Response.json({
            ...theContactsListOffering(true),
            items: [{ ...ada, id: GRACE, name: { firstName: 'Grace', lastName: 'Hopper' } }],
          })
        : Response.json({ items: [] })
    })
    const { user } = await renderTheContactsOf(qaContacts)

    await user.click(screen.getByRole('button', { name: /Modifier.*Contacts/ }))
    await user.click(await screen.findByRole('button', { name: 'Contact existant' }))
    await user.click(await screen.findByRole('button', { name: 'Grace Hopper' }))

    await waitFor(() =>
      expect(added).toEqual([
        { method: 'POST', path: `/api/organizations/${QA_CONTACTS}/contacts`, body: { personId: GRACE } },
      ]),
    )
  })

  it('offers no change of the contacts without a link to collect or to attach one', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheContactsList(false)
    await renderTheContactsOf({ ...qaContacts, _links: { self: qaContacts._links.self } })

    await waitFor(() => expect(theApi).toHaveBeenCalled())
    await act(() => vi.advanceTimersByTimeAsync(0))

    expect(screen.queryByRole('button', { name: /Modifier.*Contacts/ })).not.toBeInTheDocument()
  })
})

/** How many lines a placeholder draws. */
const skeletonLinesIn = (placeholder: HTMLElement) =>
  placeholder.querySelectorAll('[data-slot="skeleton"]').length

/** The lines a contact's item shows under its name. */
const linesUnderTheNameOf = (contact: HTMLElement) =>
  within(contact)
    .queryAllByRole('paragraph')
    .map((line) => line.textContent)

/** Whether a choice of the editor is pressed, and how it looks. */
const pressedAndShaped = (button: HTMLElement) => [
  button.getAttribute('aria-pressed'),
  button.getAttribute('data-variant'),
]
