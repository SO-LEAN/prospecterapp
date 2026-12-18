import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { withMySalesCalendar } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { chooseTheShortcut } from '@/test/sales-date-picker'
import type { Timeline } from '../queries'
import { ExchangeWith, ExchangeWithSomeone, type Gesture } from './exchange-with-someone'
import type { Chosen, InterlocutorSearch } from './with-the-chosen'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ADA = '0190a1c0-0000-7000-8000-000000000001'
const ACME = '0190a1c0-0000-7000-8000-000000000002'
const NOTED = '0190a1c0-0000-7000-8000-000000000010'

const ada: Chosen = { kind: 'person', id: ADA, name: 'Ada Lovelace' }
const acme: Chosen = { kind: 'organization', id: ACME, name: 'ACME' }

/** The search the page gives: here, one button per interlocutor it finds. */
const aSearchFinding =
  (...found: Chosen[]): InterlocutorSearch =>
  (onChoose) => (
    <ul>
      {found.map((chosen) => (
        <li key={chosen.id}>
          <button type="button" onClick={() => onChoose(chosen)}>
            {chosen.name}
          </button>
        </li>
      ))}
    </ul>
  )

type Links = Timeline['_links']

/** A timeline with no exchange, which offers the gestures given. */
const aTimelineOffering = (path: string, links: Omit<Links, 'self'>) => ({
  items: [],
  toRedact: 0,
  _links: { self: { href: path, method: 'GET' }, ...links },
})

/** Where an interlocutor's exchanges are logged, and where they are planned, from either of their timelines' paths. */
const loggedAt = (path: string) => path.replace(/\/upcoming-exchanges$/, '/exchanges')
const plannedAt = (path: string) => loggedAt(path).replace(/\/exchanges$/, '/upcoming-exchanges')

const OFFERS_ALL = (path: string) => ({
  noteExchange: { href: loggedAt(path), method: 'POST' },
  planExchange: { href: plannedAt(path), method: 'POST' },
})

type Sent = { path: string; body: unknown }

/** The form the API signs to send a file to the storage. */
const AN_UPLOAD = {
  upload: 'an-upload',
  url: 'https://storage.test/upload',
  fields: {},
  heaviest: 10_000_000,
}

/** The exchange just logged offers to attach files to it. */
const ATTACHES = { attachFile: { href: `/api/exchanges/${NOTED}/attachments`, method: 'POST' } }

/**
 * The timelines offer what is given, the API logs, plans and signs uploads, the storage takes the files. The exchange
 * just logged offers what is given. Any other reading returns nothing.
 */
function theApiAnswers(
  offered: (path: string) => Omit<Links, 'self'> = OFFERS_ALL,
  noted: object = ATTACHES,
) {
  const sent: Sent[] = []
  theApi.mockImplementation(async (input) => {
    if (!(input instanceof Request)) return new Response(null, { status: 204 })
    const request = input
    const path = new URL(request.url).pathname
    if (path === '/api/uploads') return Response.json(AN_UPLOAD)
    if (request.method === 'POST') {
      sent.push({ path, body: await request.json() })
      return Response.json(aTimelineOffering(path, offered(path)), {
        status: 201,
        headers: { Location: `/api/exchanges/${NOTED}` },
      })
    }
    if (path.endsWith('/exchanges')) return Response.json(aTimelineOffering(path, offered(path)))
    if (path === `/api/exchanges/${NOTED}`) {
      return Response.json({ id: NOTED, _links: { self: { href: path, method: 'GET' }, ...noted } })
    }
    if (path.endsWith('/meeting-place')) return Response.json({ address: null })
    return Response.json({ items: [], _links: { self: { href: path, method: 'GET' } } })
  })
  return sent
}

/** The page that opens the dialog for a gesture, as « Nouveau » does, and is told when it closes. */
function APage({ onClose }: { onClose: () => void }) {
  const [gesture, setGesture] = useState<Gesture | null>(null)

  return (
    <>
      <button type="button" onClick={() => setGesture('note')}>
        Ouvrir pour noter
      </button>
      <button type="button" onClick={() => setGesture('plan')}>
        Ouvrir pour planifier
      </button>
      <ExchangeWithSomeone
        gesture={gesture}
        onClose={() => {
          setGesture(null)
          onClose()
        }}
        interlocutorSearch={aSearchFinding(ada, acme)}
      />
    </>
  )
}

const OPENERS = { note: 'Ouvrir pour noter', plan: 'Ouvrir pour planifier' } as const

async function open(gesture: Gesture, onClose = () => {}) {
  await renderInARouter(
    <QueryClientProvider client={withMySalesCalendar(new QueryClient())}>
      <APage onClose={onClose} />
    </QueryClientProvider>,
  )
  return openAgain(gesture)
}

async function openAgain(gesture: Gesture) {
  await userEvent.click(screen.getByRole('button', { name: OPENERS[gesture] }))
  return screen.findByRole('dialog')
}

/** The paths that the page asked the API and the storage for, in order. */
const pathsAsked = () =>
  theApi.mock.calls.map(([input]) => new URL(input instanceof Request ? input.url : String(input)).pathname)

/** Leaves the page the time to act on the answers it was given. */
const theAnswersRead = () => new Promise((resolve) => setTimeout(resolve, 50))

afterEach(() => {
  vi.useRealTimers()
  theApi.mockReset()
  vi.mocked(toast.success).mockClear()
})

describe('noting an exchange with someone chosen first', () => {
  it('logs it with the organization itself once it is chosen', async () => {
    const sent = theApiAnswers()
    const onClose = vi.fn()
    const dialog = await open('note', onClose)

    await userEvent.click(within(dialog).getByRole('button', { name: 'ACME' }))
    await within(dialog).findByRole('button', { name: /^Canal/ })
    await userEvent.click(within(dialog).getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() => expect(onClose).toHaveBeenCalled())
    expect(sent).toEqual([
      {
        path: `/api/organizations/${ACME}/exchanges`,
        body: expect.objectContaining({
          personId: null,
          exchange: expect.objectContaining({ channel: 'call' }),
        }),
      },
    ])
  })

  it('logs it with the contact once they are chosen', async () => {
    const sent = theApiAnswers()
    const onClose = vi.fn()
    const dialog = await open('note', onClose)

    await userEvent.click(within(dialog).getByRole('button', { name: 'Ada Lovelace' }))
    await within(dialog).findByRole('button', { name: /^Canal/ })
    await userEvent.click(within(dialog).getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() => expect(onClose).toHaveBeenCalled())
    expect(sent).toEqual([
      { path: `/api/contacts/${ADA}/exchanges`, body: expect.objectContaining({ channel: 'call' }) },
    ])
  })

  it.each([ada, acme])('attaches the files chosen to the exchange logged with $name', async ({ name }) => {
    const sent = theApiAnswers()
    const dialog = await open('note')

    await userEvent.click(within(dialog).getByRole('button', { name }))
    await within(dialog).findByRole('button', { name: /^Canal/ })
    await userEvent.upload(
      within(dialog).getByLabelText('choisissez-les'),
      new File(['devis'], 'devis.pdf', { type: 'application/pdf' }),
    )
    await userEvent.click(within(dialog).getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() =>
      expect(sent).toContainEqual({
        path: `/api/exchanges/${NOTED}/attachments`,
        body: { upload: 'an-upload', name: 'devis.pdf' },
      }),
    )
    await waitFor(() => expect(toast.success).toHaveBeenCalledWith('Fichier joint'))
  })

  it.each([ada, acme])(
    'sends no file when the exchange logged with $name offers to attach none',
    async ({ name }) => {
      theApiAnswers(OFFERS_ALL, {})
      const dialog = await open('note')

      await userEvent.click(within(dialog).getByRole('button', { name }))
      await within(dialog).findByRole('button', { name: /^Canal/ })
      await userEvent.upload(
        within(dialog).getByLabelText('choisissez-les'),
        new File(['devis'], 'devis.pdf', { type: 'application/pdf' }),
      )
      await userEvent.click(within(dialog).getByRole('button', { name: 'Enregistrer' }))

      await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
      await theAnswersRead()
      expect(pathsAsked()).not.toContain('/api/uploads')
      expect(toast.success).not.toHaveBeenCalledWith('Fichier joint')
    },
  )

  it.each([ada, acme])(
    'says when $name may not be noted with, and goes back to the search',
    async ({ name }) => {
      theApiAnswers((path) => ({ planExchange: { href: plannedAt(path), method: 'POST' } }))
      const dialog = await open('note')

      await userEvent.click(within(dialog).getByRole('button', { name }))

      expect(
        await within(dialog).findByText(`Vous ne pouvez pas noter d’échange avec ${name}.`),
      ).toBeInTheDocument()
      expect(within(dialog).queryByRole('button', { name: 'Enregistrer' })).not.toBeInTheDocument()
      await userEvent.click(within(dialog).getByRole('button', { name: 'Retour' }))
      expect(within(dialog).getByRole('button', { name })).toBeInTheDocument()
    },
  )
})

/** A call planned with « Demain », at 9:00 the day after the moment of the tests. */
const aCallTomorrowAtNine = () =>
  expect.objectContaining({ channel: 'call', occurredAt: new Date(2026, 10, 19, 9, 0).toISOString() })

describe('planning an exchange with someone chosen first', () => {
  it.each([
    [ada, `/api/contacts/${ADA}/upcoming-exchanges`, aCallTomorrowAtNine],
    [
      acme,
      `/api/organizations/${ACME}/upcoming-exchanges`,
      () => ({ personId: null, exchange: aCallTomorrowAtNine() }),
    ],
  ])('plans it with $name once chosen', async ({ name }, path, planned) => {
    const sent = theApiAnswers()
    const onClose = vi.fn()
    const dialog = await open('plan', onClose)

    expect(within(dialog).getByRole('heading', { name: 'Planifier un échange' })).toBeInTheDocument()
    await userEvent.click(within(dialog).getByRole('button', { name }))
    await userEvent.click(await within(dialog).findByRole('radio', { name: 'Appel' }))
    await chooseTheShortcut(userEvent, 'Demain', 'Quand')
    await userEvent.click(within(dialog).getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() => expect(onClose).toHaveBeenCalled())
    expect(sent).toEqual([{ path, body: planned() }])
  })
})

describe("an exchange's dialog with someone first chosen", () => {
  it('says that the member first chooses who the exchange is with', async () => {
    theApiAnswers()
    const dialog = await open('note')

    expect(within(dialog).getByRole('heading', { name: 'Noter un échange' })).toBeInTheDocument()
    expect(
      within(dialog).getByText('Avec un contact ou une organisation, à choisir d’abord.'),
    ).toBeInTheDocument()
  })

  it('leaves the search once someone is chosen', async () => {
    theApiAnswers()
    const dialog = await open('note')

    await userEvent.click(within(dialog).getByRole('button', { name: 'Ada Lovelace' }))

    expect(await within(dialog).findByRole('button', { name: /^Canal/ })).toBeInTheDocument()
    expect(within(dialog).queryByRole('button', { name: 'ACME' })).not.toBeInTheDocument()
  })

  it('goes back to the search when the planning is cancelled', async () => {
    theApiAnswers()
    const dialog = await open('plan')

    await userEvent.click(within(dialog).getByRole('button', { name: 'ACME' }))
    await userEvent.click(await within(dialog).findByRole('button', { name: 'Annuler' }))

    expect(within(dialog).getByRole('button', { name: 'ACME' })).toBeInTheDocument()
  })

  it('closes on Escape, and opens again on the search', async () => {
    theApiAnswers()
    const onClose = vi.fn()
    const dialog = await open('plan', onClose)
    await userEvent.click(within(dialog).getByRole('button', { name: 'Ada Lovelace' }))
    await within(dialog).findByRole('button', { name: 'Annuler' })

    await userEvent.keyboard('{Escape}')

    expect(onClose).toHaveBeenCalledOnce()
    const again = await openAgain('plan')
    expect(within(again).getByRole('button', { name: 'Ada Lovelace' })).toBeInTheDocument()
  })
})

/** A list's page whose row holds ACME: a gesture on the row opens the dialog with ACME already chosen. */
function AListOfOrganizations({ onClose }: { onClose: () => void }) {
  const [gesture, setGesture] = useState<Gesture | null>(null)

  return (
    <>
      <button type="button" onClick={() => setGesture('note')}>
        Noter avec ACME
      </button>
      <button type="button" onClick={() => setGesture('plan')}>
        Planifier avec ACME
      </button>
      <ExchangeWith
        opened={gesture && { gesture, chosen: acme }}
        onClose={() => {
          setGesture(null)
          onClose()
        }}
      />
    </>
  )
}

const ROW_GESTURES = { note: 'Noter avec ACME', plan: 'Planifier avec ACME' } as const

async function openFromTheRow(gesture: Gesture, onClose = () => {}) {
  await renderInARouter(
    <QueryClientProvider client={withMySalesCalendar(new QueryClient())}>
      <AListOfOrganizations onClose={onClose} />
    </QueryClientProvider>,
  )
  await userEvent.click(screen.getByRole('button', { name: ROW_GESTURES[gesture] }))
  return screen.findByRole('dialog')
}

describe('an exchange with someone already chosen, from a row', () => {
  it('plans it with the row’s organization, without a search', async () => {
    const sent = theApiAnswers()
    const onClose = vi.fn()
    const dialog = await openFromTheRow('plan', onClose)

    expect(within(dialog).getByRole('heading', { name: 'Planifier un échange' })).toBeInTheDocument()
    expect(
      within(dialog).getByText('Un appel, un rendez-vous ou une visio à venir avec ACME.'),
    ).toBeInTheDocument()
    await userEvent.click(await within(dialog).findByRole('radio', { name: 'Appel' }))
    await chooseTheShortcut(userEvent, 'Demain', 'Quand')
    await userEvent.click(within(dialog).getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() => expect(onClose).toHaveBeenCalled())
    expect(sent).toEqual([
      {
        path: `/api/organizations/${ACME}/upcoming-exchanges`,
        body: { personId: null, exchange: aCallTomorrowAtNine() },
      },
    ])
  })

  it('warns that the organization’s school zone is on holiday on the day proposed', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2027-02-08T08:00'))
    theApiAnswers()
    const timelines = theApi.getMockImplementation() as typeof fetch
    theApi.mockImplementation(async (input) =>
      input instanceof Request && new URL(input.url).pathname === `/api/organizations/${ACME}`
        ? Response.json({ id: ACME, address: { postalCode: '75015', city: 'Paris', country: 'FR' } })
        : timelines(input),
    )
    const dialog = await openFromTheRow('plan')

    expect(
      await within(dialog).findByText('Paris est en zone C, en vacances d’hiver ce jour-là.'),
    ).toBeInTheDocument()
  })

  it('logs it with the row’s organization, without a search', async () => {
    const sent = theApiAnswers()
    const onClose = vi.fn()
    const dialog = await openFromTheRow('note', onClose)

    expect(within(dialog).getByRole('heading', { name: 'Noter un échange' })).toBeInTheDocument()
    expect(within(dialog).getByText('Un appel, un message ou un rendez-vous avec ACME.')).toBeInTheDocument()
    await within(dialog).findByRole('button', { name: /^Canal/ })
    await userEvent.click(within(dialog).getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() => expect(onClose).toHaveBeenCalled())
    expect(sent).toEqual([
      {
        path: `/api/organizations/${ACME}/exchanges`,
        body: expect.objectContaining({
          personId: null,
          exchange: expect.objectContaining({ channel: 'call' }),
        }),
      },
    ])
  })

  it('says when the organization may not be noted with, and closes on « Retour »', async () => {
    theApiAnswers((path) => ({ planExchange: { href: plannedAt(path), method: 'POST' } }))
    const onClose = vi.fn()
    const dialog = await openFromTheRow('note', onClose)

    expect(
      await within(dialog).findByText('Vous ne pouvez pas noter d’échange avec ACME.'),
    ).toBeInTheDocument()
    await userEvent.click(within(dialog).getByRole('button', { name: 'Retour' }))

    expect(onClose).toHaveBeenCalledOnce()
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it('closes when the planning is cancelled', async () => {
    theApiAnswers()
    const onClose = vi.fn()
    const dialog = await openFromTheRow('plan', onClose)

    await userEvent.click(await within(dialog).findByRole('button', { name: 'Annuler' }))

    expect(onClose).toHaveBeenCalledOnce()
  })

  it('closes on Escape', async () => {
    theApiAnswers()
    const onClose = vi.fn()
    await openFromTheRow('plan', onClose)

    await userEvent.keyboard('{Escape}')

    expect(onClose).toHaveBeenCalledOnce()
  })
})
