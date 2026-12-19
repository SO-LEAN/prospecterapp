import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { toast } from 'sonner'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { GESTURES_COLUMN, LINE_COLUMNS, TITLE_COLUMN, WHEN_COLUMN } from '@/shared/ui/line-columns'
import { LineWithKeys } from '@/shared/ui/line-keys'
import { Toaster } from '@/shared/ui/sonner'
import { TooltipProvider } from '@/shared/ui/tooltip'
import { renderInARouter } from '@/test/render-in-a-router'
import { ContactToAttachLine } from './components/contact-to-attach-line'
import { ErasureReminders } from './components/erasure-reminders'
import { ToAttachBanner } from './components/to-attach-banner'
import { daysBeforeErasure } from './erasure'
import type { ContactToAttach, ToAttach } from './queries'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.hoisted(() => {
  window.matchMedia = (query: string) =>
    ({
      matches: false,
      media: query,
      addEventListener: () => undefined,
      removeEventListener: () => undefined,
    }) as unknown as MediaQueryList
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

/** Wednesday 18 November 2026, 10:00 in the browser's time zone. */
const NOW = new Date(2026, 10, 18, 10, 0)
const ADA = '0190a1c0-0000-7000-8000-00000000a000'
const ACME = '0190a1c0-0000-7000-8000-00000000ac00'
const CREATED = '0190a1c0-0000-7000-8000-00000000c000'

/** Ada Lovelace, met in a video call. She is erased from the start of the given day if nobody attaches her. */
function ada(erasedOn: Date, email = 'ada@acme.fr', proposes = true): ContactToAttach {
  return {
    id: ADA,
    name: { firstName: 'Ada', lastName: 'Lovelace' },
    email,
    lastMeetingAt: new Date(2026, 10, 20, 14, 0).toISOString(),
    erasableFrom: erasedOn.toISOString(),
    _links: {
      self: { href: `/api/contacts/${ADA}`, method: 'GET' },
      ...(proposes && {
        proposedOrganization: { href: `/api/contacts/${ADA}/proposed-organization`, method: 'GET' },
      }),
    },
  }
}

const sent = () =>
  theApi.mock.calls
    .map(([request]) => request as Request)
    .filter((request) => request.method === 'POST')
    .map(async (request) => [new URL(request.url).pathname, await request.clone().json()] as const)

/** An organization of mine, which offers to attach a contact unless the test says otherwise. */
const anOrganization = (id: string, name: string, offersToAttach = true) => ({
  id,
  name,
  _links: {
    self: { href: `/api/organizations/${id}`, method: 'GET' },
    ...(offersToAttach && { addContact: { href: `/api/organizations/${id}/contacts`, method: 'POST' } }),
  },
})

type Organization = ReturnType<typeof anOrganization>

const toStartProspecting = { startProspecting: { href: '/api/organizations', method: 'POST' } }

/**
 * The API proposes the organization given, and its search finds the given ones. The organizations list offers to start
 * prospecting unless the test says otherwise.
 */
function theApiProposes(
  organization: Organization | null,
  {
    found = [],
    startsProspecting = true,
    created = anOrganization(CREATED, 'Acme'),
  }: { found?: Organization[]; startsProspecting?: boolean; created?: Organization } = {},
) {
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    if (pathname.endsWith('/proposed-organization')) return Response.json({ organization })
    if (pathname === '/api/organizations' && request.method === 'GET')
      return Response.json({ items: found, _links: startsProspecting ? toStartProspecting : {} })
    if (pathname === '/api/organizations') return Response.json(created, { status: 201 })
    return Response.json({ id: ACME }, { status: 200 })
  })
}

async function show(ui: React.ReactNode) {
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      {ui}
      <Toaster />
    </QueryClientProvider>,
  )
}

/** The contact's line, in the list of what is to process. */
const showTheLine = (contact: ContactToAttach) =>
  show(
    <ul>
      <li>
        <ContactToAttachLine contact={contact} />
      </li>
    </ul>,
  )

const theLine = () => screen.getByRole('listitem').firstElementChild as HTMLElement

beforeEach(() => {
  vi.useFakeTimers({ now: NOW, shouldAdvanceTime: true })
  localStorage.clear()
})

afterEach(() => {
  toast.dismiss()
  vi.useRealTimers()
  theApi.mockReset()
})

describe('the days before the erasure', () => {
  it('counts the days left until the start of the day of the erasure', () => {
    expect(daysBeforeErasure(new Date(2026, 10, 25).toISOString(), NOW)).toBe(7)
    expect(daysBeforeErasure(new Date(2026, 10, 19).toISOString(), NOW)).toBe(1)
    expect(daysBeforeErasure(new Date(2026, 11, 20).toISOString(), NOW)).toBe(32)
  })
})

describe('a contact to attach, as a line to process', () => {
  it('shows each with their email below their name, and the days left before their erasure, orange from a week, red the day before', async () => {
    await showTheLine(ada(new Date(2026, 10, 25)))

    const line = theLine()
    expect(within(line).getByRole('link', { name: 'Ada Lovelace' })).toHaveAttribute(
      'href',
      `/contacts/${ADA}`,
    )
    expect(line.querySelector('[data-slot="line-details"]')).toHaveTextContent(/^ada@acme\.fr$/)
    expect(within(line).getByTitle('Effacé dans 7 jours')).toHaveAttribute('data-urgency', 'soon')
  })

  it('says when they were last met in the column where an exchange says when it happens: its day, and its hour below', async () => {
    await showTheLine(ada(new Date(2026, 10, 25)))

    const lastMeeting = theLine().querySelector('time') as HTMLElement
    expect(lastMeeting).toHaveAttribute('datetime', new Date(2026, 10, 20, 14, 0).toISOString())
    expect(lastMeeting).toHaveClass(...WHEN_COLUMN.split(' '))
    expect([...lastMeeting.children].map((part) => [part.textContent, part.className])).toEqual([
      ['ven. 20 nov.', 'block font-semibold'],
      ['14h00', 'block text-muted-foreground text-xs'],
    ])
  })

  it('shows the days left in short, and says them in full to a screen reader', async () => {
    await showTheLine(ada(new Date(2026, 10, 25)))

    const days = screen.getByTitle('Effacé dans 7 jours')
    expect(within(days).getByText('7 jours')).toHaveAttribute('aria-hidden', 'true')
    expect(within(days).getByText('Effacé dans 7 jours')).toHaveClass('sr-only')
  })

  it('opens each line on the figure of a person, in a round tile', async () => {
    await showTheLine(ada(new Date(2026, 10, 25)))

    const tile = theLine().firstElementChild
    expect(tile).toHaveClass('rounded-full', 'shrink-0')
    expect(tile).toHaveAttribute('aria-hidden', 'true')
    expect(tile?.querySelector('svg')).toHaveClass('lucide-user-round')
  })

  it('shows the days left in a neutral chip until the last week', async () => {
    await showTheLine(ada(new Date(2026, 11, 20)))

    const days = screen.getByTitle('Effacé dans 32 jours')
    expect(days).toHaveAttribute('data-urgency', 'later')
    expect(days).toHaveClass('border', 'bg-muted', 'text-muted-foreground')
  })

  it('shapes the days left as a small rounded chip', async () => {
    await showTheLine(ada(new Date(2026, 11, 20)))

    expect(screen.getByTitle('Effacé dans 32 jours')).toHaveClass('rounded-md', 'px-1.5', 'py-0.5', 'text-xs')
  })

  it('says the day before in red', async () => {
    await showTheLine(ada(new Date(2026, 10, 19)))

    expect(screen.getByTitle('Effacé dans 1 jour')).toHaveAttribute('data-urgency', 'imminent')
  })

  it('puts its name and email, then its days left and its attachment, in an exchange’s columns, set by classes jsdom does not compute', async () => {
    await showTheLine(ada(new Date(2026, 11, 20)))

    const days = screen.getByTitle('Effacé dans 32 jours')
    expect(theLine()).toHaveClass(...LINE_COLUMNS.split(' '))
    expect(screen.getByRole('link', { name: 'Ada Lovelace' }).parentElement).toHaveClass(
      ...TITLE_COLUMN.split(' '),
    )
    expect(days.parentElement).toHaveClass(...GESTURES_COLUMN.split(' '))
    expect(days.parentElement).toContainElement(screen.getByRole('button', { name: 'Rattacher' }))
  })

  describe('on a phone, its layout set by its classes that jsdom does not compute', () => {
    it('leaves the icon of the attachment out, to keep room for the date', async () => {
      await showTheLine(ada(new Date(2026, 11, 20)))

      expect(screen.getByRole('button', { name: 'Rattacher' }).querySelector('svg')).toHaveClass(
        'max-sm:hidden',
      )
    })

    it('offers to attach on a target of 44 pixels', async () => {
      await showTheLine(ada(new Date(2026, 11, 20)))

      expect(screen.getByRole('button', { name: 'Rattacher' })).toHaveClass('h-11', 'sm:h-8')
    })
  })

  it('offers to attach as a secondary action', async () => {
    await showTheLine(ada(new Date(2026, 11, 20)))

    expect(screen.getByRole('button', { name: 'Rattacher' })).toHaveAttribute('data-variant', 'outline')
  })

  /** The contact's line in « À traiter », answering keys now or not. */
  const showTheLineWithKeys = (answering: boolean) =>
    show(
      <TooltipProvider>
        <ul>
          <li>
            <LineWithKeys answering={answering}>
              <ContactToAttachLine contact={ada(new Date(2026, 11, 20))} />
            </LineWithKeys>
          </li>
        </ul>
      </TooltipProvider>,
    )

  it('names T as the key of « Rattacher », and shows it in its tooltip, on a line that answers keys', async () => {
    await showTheLineWithKeys(true)
    const attach = screen.getByRole('button', { name: 'Rattacher' })

    await userEvent.hover(attach)

    expect(attach).toHaveAttribute('aria-keyshortcuts', 'T')
    expect(await screen.findByRole('tooltip')).toHaveTextContent(/^RattacherT$/)
  })

  it('neither names nor shows a key on a line that does not answer keys now', async () => {
    await showTheLineWithKeys(false)
    const attach = screen.getByRole('button', { name: 'Rattacher' })

    await userEvent.hover(attach)

    expect(attach).not.toHaveAttribute('aria-keyshortcuts')
    expect(screen.queryByRole('tooltip')).not.toBeInTheDocument()
  })

  it('names the contact in the dialog that attaches them, and Échap closes it', async () => {
    theApiProposes(anOrganization(ACME, 'ACME'))
    await showTheLine(ada(new Date(2026, 11, 20)))

    await userEvent.click(screen.getByRole('button', { name: 'Rattacher' }))
    expect(await screen.findByRole('dialog', { name: 'Rattacher Ada Lovelace' })).toBeInTheDocument()
    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
  })

  it('attaches the contact to the organization proposed by the domain of their email', async () => {
    theApiProposes(anOrganization(ACME, 'ACME'))
    await showTheLine(ada(new Date(2026, 11, 20)))

    await userEvent.click(screen.getByRole('button', { name: 'Rattacher' }))
    await userEvent.click(await screen.findByRole('button', { name: 'Rattacher à ACME' }))

    await waitFor(async () =>
      expect(await Promise.all(sent())).toEqual([[`/api/organizations/${ACME}/contacts`, { personId: ADA }]]),
    )
  })

  it('offers no attachment to the organization proposed when it does not offer it', async () => {
    theApiProposes(anOrganization(ACME, 'ACME', false))
    await showTheLine(ada(new Date(2026, 11, 20)))

    await userEvent.click(screen.getByRole('button', { name: 'Rattacher' }))

    expect(await screen.findByRole('dialog', { name: 'Rattacher Ada Lovelace' })).toBeInTheDocument()
    await waitFor(() =>
      expect(theApi.mock.calls.map(([request]) => new URL((request as Request).url).pathname)).toContain(
        `/api/contacts/${ADA}/proposed-organization`,
      ),
    )
    await act(() => vi.advanceTimersByTimeAsync(0))
    expect(screen.queryByRole('button', { name: 'Rattacher à ACME' })).not.toBeInTheDocument()
  })

  it('offers to attach to the organizations found that offer it only', async () => {
    const GLOBEX = '0190a1c0-0000-7000-8000-00000000b100'
    theApiProposes(null, { found: [anOrganization(ACME, 'ACME', false), anOrganization(GLOBEX, 'Globex')] })
    await showTheLine(ada(new Date(2026, 11, 20)))

    await userEvent.click(screen.getByRole('button', { name: 'Rattacher' }))
    await userEvent.type(
      await screen.findByRole('searchbox', { name: 'Rechercher une de mes organisations…' }),
      'A',
    )

    expect(await screen.findByRole('button', { name: 'Rattacher à Globex' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Rattacher à ACME' })).not.toBeInTheDocument()
  })

  it('attaches the contact to an organization found, the only one that offers it', async () => {
    const GLOBEX = '0190a1c0-0000-7000-8000-00000000b100'
    theApiProposes(null, { found: [anOrganization(ACME, 'ACME', false), anOrganization(GLOBEX, 'Globex')] })
    await showTheLine(ada(new Date(2026, 11, 20)))

    await userEvent.click(screen.getByRole('button', { name: 'Rattacher' }))
    await userEvent.type(
      await screen.findByRole('searchbox', { name: 'Rechercher une de mes organisations…' }),
      'A',
    )
    const globex = await screen.findByRole('button', { name: 'Rattacher à Globex' })
    expect(screen.queryAllByRole('button', { name: /^Rattacher à/ })).toHaveLength(1)
    await userEvent.click(globex)

    await waitFor(async () =>
      expect(await Promise.all(sent())).toEqual([
        [`/api/organizations/${GLOBEX}/contacts`, { personId: ADA }],
      ]),
    )
  })

  it('offers no organization found until a text is searched, nor once it is cleared', async () => {
    const GLOBEX = '0190a1c0-0000-7000-8000-00000000b100'
    theApiProposes(null, { found: [anOrganization(GLOBEX, 'Globex')] })
    await showTheLine(ada(new Date(2026, 11, 20)))

    await userEvent.click(screen.getByRole('button', { name: 'Rattacher' }))
    const search = await screen.findByRole('searchbox', { name: 'Rechercher une de mes organisations…' })
    await waitFor(() =>
      expect(theApi.mock.calls.map(([request]) => new URL((request as Request).url).search)).toContain('?q='),
    )
    await act(() => vi.advanceTimersByTimeAsync(0))
    expect(screen.queryByRole('button', { name: 'Rattacher à Globex' })).not.toBeInTheDocument()
    await userEvent.type(search, 'G')
    await screen.findByRole('button', { name: 'Rattacher à Globex' })

    await userEvent.clear(search)

    expect(screen.queryByRole('button', { name: 'Rattacher à Globex' })).not.toBeInTheDocument()
  })

  it('offers no new organization when the organizations list does not offer to start prospecting', async () => {
    theApiProposes(anOrganization(ACME, 'ACME'), { startsProspecting: false })
    await showTheLine(ada(new Date(2026, 11, 20)))

    await userEvent.click(screen.getByRole('button', { name: 'Rattacher' }))

    expect(await screen.findByRole('button', { name: 'Rattacher à ACME' })).toBeInTheDocument()
    await waitFor(() =>
      expect(
        theApi.mock.calls.map(([request]) => {
          const { pathname, search } = new URL((request as Request).url)
          return `${pathname}${search}`
        }),
      ).toContain('/api/organizations?q='),
    )
    expect(screen.queryByRole('button', { name: 'Nouvelle organisation' })).not.toBeInTheDocument()
  })

  it('creates a new organization for their domain, its name deduced from it, then attaches them to it', async () => {
    theApiProposes(null)
    await showTheLine(ada(new Date(2026, 11, 20)))

    await userEvent.click(screen.getByRole('button', { name: 'Rattacher' }))
    await userEvent.click(await screen.findByRole('button', { name: 'Nouvelle organisation' }))
    expect(screen.getByRole('textbox', { name: 'Raison sociale' })).toHaveValue('Acme')
    expect(screen.getByRole('textbox', { name: 'E-mail' })).toHaveValue('contact@acme.fr')
    await userEvent.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await waitFor(async () =>
      expect(await Promise.all(sent())).toEqual([
        [
          '/api/organizations',
          {
            legalIdentity: { corporateName: 'Acme', form: null, type: null, siret: null },
            contactDetails: {
              email: 'contact@acme.fr',
              phoneNumber: null,
              language: null,
              links: [],
              website: null,
            },
            address: null,
            observations: null,
            holdingId: null,
          },
        ],
        [`/api/organizations/${CREATED}/contacts`, { personId: ADA }],
      ]),
    )
  })

  it('attaches the contact to no organization created that does not offer it', async () => {
    theApiProposes(null, { created: anOrganization(CREATED, 'Acme', false) })
    await showTheLine(ada(new Date(2026, 11, 20)))

    await userEvent.click(screen.getByRole('button', { name: 'Rattacher' }))
    await userEvent.click(await screen.findByRole('button', { name: 'Nouvelle organisation' }))
    await userEvent.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() =>
      expect(theApi.mock.calls.some(([request]) => (request as Request).method === 'POST')).toBe(true),
    )
    await act(() => vi.advanceTimersByTimeAsync(1_000))
    expect((await Promise.all(sent())).map(([path]) => path)).toEqual(['/api/organizations'])
  })

  it('closes once it created an organization that does not offer to attach the contact', async () => {
    theApiProposes(null, { created: anOrganization(CREATED, 'Acme', false) })
    await showTheLine(ada(new Date(2026, 11, 20)))

    await userEvent.click(screen.getByRole('button', { name: 'Rattacher' }))
    await userEvent.click(await screen.findByRole('button', { name: 'Nouvelle organisation' }))
    await userEvent.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
  })

  it('offers no attachment without the right to manage personal data', async () => {
    await showTheLine(ada(new Date(2026, 11, 20), '*****', false))

    expect(screen.queryByRole('button', { name: 'Rattacher' })).not.toBeInTheDocument()
  })
})

describe('the banner of the page of a contact to attach', () => {
  it('says the day they are erased without attachment', async () => {
    await show(
      <ToAttachBanner
        contactId={ADA}
        toAttach={{
          lastMeetingAt: NOW.toISOString(),
          erasableFrom: new Date(2026, 11, 20).toISOString(),
          colleagues: [],
        }}
      />,
    )

    expect(screen.getByRole('status')).toHaveTextContent('Contact à rattacher, effacé le dim. 20 déc.')
  })
})

describe('the transfer of a contact to attach to a colleague', () => {
  const GRACE = '0190a1c0-0000-7000-8000-00000000b000'
  const transfer = { href: `/api/contacts/${ADA}/transfers`, method: 'POST' }
  const grace = { id: GRACE, name: { firstName: 'Grace', lastName: 'Hopper' }, email: 'grace@solean-it.io' }
  const anonymous = (id: string, email: string | null) => ({
    id,
    name: { firstName: null, lastName: null },
    email,
  })

  /** The banner of Ada Lovelace's page, which lists the colleagues the API accepts, and links her transfer. */
  const showTheBanner = (
    colleagues: ToAttach['colleagues'],
    transferring?: { name: string; transfer: typeof transfer },
  ) => {
    theApi.mockImplementation(async () => new Response(null, { status: 204 }))
    return show(
      <ToAttachBanner
        contactId={ADA}
        toAttach={{
          lastMeetingAt: NOW.toISOString(),
          erasableFrom: new Date(2026, 11, 20).toISOString(),
          colleagues,
        }}
        transferring={transferring}
      />,
    )
  }

  const openTheTransfer = async () => {
    await userEvent.click(screen.getByRole('button', { name: 'Transférer à un collègue' }))
    return screen.findByRole('dialog', { name: 'Transférer Ada Lovelace à un collègue' })
  }

  const offered = (dialog: HTMLElement) =>
    within(dialog)
      .queryAllByRole('button', { name: /^Transférer à / })
      .map((button) => button.textContent)

  it('offers no transfer when the page does not link it', async () => {
    await showTheBanner([grace])

    expect(screen.queryByRole('button', { name: 'Transférer à un collègue' })).not.toBeInTheDocument()
  })

  it('offers to transfer to the colleagues the page lists, and to no one else', async () => {
    await showTheBanner([grace], { name: 'Ada Lovelace', transfer })

    const dialog = await openTheTransfer()

    expect(offered(dialog)).toEqual(['Transférer à Grace Hopper'])
    expect(dialog).not.toHaveTextContent('Aucun collègue')
  })

  it('names a colleague by their e-mail until they complete their profile', async () => {
    await showTheBanner([anonymous(GRACE, 'newcomer@solean-it.io')], { name: 'Ada Lovelace', transfer })

    expect(offered(await openTheTransfer())).toEqual(['Transférer à newcomer@solean-it.io'])
  })

  it('names a colleague without a name or an e-mail as a member without a name', async () => {
    await showTheBanner([anonymous(GRACE, null)], { name: 'Ada Lovelace', transfer })

    expect(offered(await openTheTransfer())).toEqual(['Transférer à Membre sans nom'])
  })

  it('says that no colleague may receive the contact when the page lists none', async () => {
    await showTheBanner([], { name: 'Ada Lovelace', transfer })

    expect(await openTheTransfer()).toHaveTextContent(
      'Aucun collègue ne peut recevoir ce contact : il faut le droit de gérer les données personnelles.',
    )
  })

  it('closes on Échap, transferring nothing', async () => {
    await showTheBanner([grace], { name: 'Ada Lovelace', transfer })
    await openTheTransfer()

    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(sent()).toEqual([])
  })

  it('transfers the contact to the colleague chosen, then closes', async () => {
    await showTheBanner([grace], { name: 'Ada Lovelace', transfer })

    await userEvent.click(
      within(await openTheTransfer()).getByRole('button', { name: 'Transférer à Grace Hopper' }),
    )

    await waitFor(async () =>
      expect(await Promise.all(sent())).toEqual([[`/api/contacts/${ADA}/transfers`, { colleagueId: GRACE }]]),
    )
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
  })

  it('says the contact is transferred', async () => {
    await showTheBanner([grace], { name: 'Ada Lovelace', transfer })

    await userEvent.click(
      within(await openTheTransfer()).getByRole('button', { name: 'Transférer à Grace Hopper' }),
    )

    expect(await screen.findByText('Contact transféré')).toBeInTheDocument()
  })
})

describe('the reminders before the erasure', () => {
  it('reminds a week before the erasure', async () => {
    await show(<ErasureReminders contacts={[ada(new Date(2026, 10, 25))]} />)

    expect(await screen.findByText('Ada Lovelace — Effacé dans 7 jours')).toBeInTheDocument()
  })

  it('opens the attachment from the reminder', async () => {
    theApiProposes(anOrganization(ACME, 'ACME'))
    await show(<ErasureReminders contacts={[ada(new Date(2026, 10, 25))]} />)

    await userEvent.click(await screen.findByRole('button', { name: 'Rattacher' }))

    expect(await screen.findByRole('dialog', { name: 'Rattacher Ada Lovelace' })).toBeInTheDocument()
    expect(await screen.findByRole('button', { name: 'Rattacher à ACME' })).toBeInTheDocument()
  })

  it('reminds the day before', async () => {
    await show(<ErasureReminders contacts={[ada(new Date(2026, 10, 19))]} />)

    expect(await screen.findByText('Ada Lovelace — Effacé dans 1 jour')).toBeInTheDocument()
  })

  it('reminds nothing more than a week before', async () => {
    await show(<ErasureReminders contacts={[ada(new Date(2026, 10, 30))]} />)
    await act(async () => vi.advanceTimersByTimeAsync(100))

    expect(screen.queryByText(/Ada Lovelace — Effacé dans/)).not.toBeInTheDocument()
  })
})
