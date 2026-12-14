import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { SignUpReview } from '@/features/sign-ups/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The super administrator's mode (ADR 0262): the sign-ups they validate, refuse or freeze, apart from Prospecter. */

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: {
    accessToken: async () => 'an access token',
    renewedAccessToken: async () => null,
    signOut: async () => {},
    signOutEverywhere: async () => {},
  },
}))

const aMember: Account = {
  name: { firstName: 'Claire', lastName: 'Rousseau' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'SOLEAN IT' } },
  _links: { self: { href: '/api/me', method: 'GET' } },
}

/** My account leads a super administrator, and nobody else, to the sign-ups. */
const aSuperAdministrator: Account = {
  ...aMember,
  _links: { ...aMember._links, signUps: { href: '/api/sign-ups', method: 'GET' } },
}

const MARTIN = '0190a1c0-0000-7000-8000-00000000b001'
const DUPONT = '0190a1c0-0000-7000-8000-00000000b002'

/** A sign-up to validate, whose links offer every decision. */
const atelierMartin: SignUpReview = {
  id: MARTIN,
  organization: { corporateName: 'Atelier Martin', form: 'SARL' },
  email: 'julie@example.com',
  status: 'awaitingValidation',
  attempts: 2,
  signedUpAt: '2026-12-10T09:00:00+00:00',
  modifiedAt: '2026-12-12T09:00:00+00:00',
  _links: {
    self: { href: `/api/sign-ups/${MARTIN}`, method: 'GET' },
    accept: { href: `/api/sign-ups/${MARTIN}/acceptance`, method: 'POST' },
    refuse: { href: `/api/sign-ups/${MARTIN}/refusal`, method: 'POST' },
    freeze: { href: `/api/sign-ups/${MARTIN}/freeze`, method: 'POST' },
  },
}

/** A frozen sign-up: it can still be accepted or refused, not frozen again. */
const duPontFrozen: SignUpReview = {
  id: DUPONT,
  organization: { corporateName: 'Dupont & Fils', form: null },
  email: null,
  status: 'frozen',
  attempts: 1,
  signedUpAt: '2026-12-11T09:00:00+00:00',
  modifiedAt: '2026-12-13T09:00:00+00:00',
  _links: {
    self: { href: `/api/sign-ups/${DUPONT}`, method: 'GET' },
    accept: { href: `/api/sign-ups/${DUPONT}/acceptance`, method: 'POST' },
    refuse: { href: `/api/sign-ups/${DUPONT}/refusal`, method: 'POST' },
  },
}

const listOf = (list: string, ...items: SignUpReview[]) => ({
  items,
  _links: { self: { href: `/api/sign-ups?list=${list}`, method: 'GET' } },
})

type Sent = { method: string; path: string }

/** The API serves my account, the shell's reads and the given answers, by path and query or by `POST <path>`. */
function theApiAnswers(me: Account, answers: Record<string, unknown> = {}) {
  const sent: Sent[] = []
  const read: string[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const url = new URL(request.url)
    if (request.method !== 'GET') {
      sent.push({ method: request.method, path: url.pathname })
      return Response.json(answers[`${request.method} ${url.pathname}`] ?? {})
    }
    read.push(`${url.pathname}${url.search}`)
    const answered: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': {
        connections: [],
        _links: { self: { href: '/api/me/connections', method: 'GET' } },
      },
      '/api/me/reminders': {
        enabled: false,
        minutesBefore: 10,
        _links: { self: { href: '/api/me/reminders', method: 'GET' } },
      },
      ...answers,
    }
    return Response.json(
      answered[`${url.pathname}${url.search}`] ??
        answered[url.pathname] ?? { items: [], toDos: [], contactsToAttach: [], _links: {} },
    )
  })
  return { sent, read }
}

describe('the super administrator’s mode', () => {
  afterEach(() => theApi.mockReset())

  it('opens from the button beside « Nouveau », with its banner and its menu', async () => {
    theApiAnswers(aSuperAdministrator, { '/api/sign-ups': listOf('toValidate') })
    const router = await renderTheSpaAt('/catalogue')

    await userEvent.click(await screen.findByRole('link', { name: 'Super administrateur' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/super-admin/sign-ups'))
    const [banner] = await screen.findAllByRole('banner')
    expect(banner).toHaveTextContent('Mode super administrateur')
    const menu = screen.getByRole('navigation', { name: 'Menu du super administrateur' })
    expect(
      within(menu)
        .getAllByRole('link')
        .map((entry) => entry.textContent),
    ).toEqual(['Inscriptions à valider', 'Inscriptions refusées'])
    expect(screen.queryByRole('button', { name: 'Nouveau' })).not.toBeInTheDocument()
  })

  it('leads back to Prospecter', async () => {
    theApiAnswers(aSuperAdministrator, { '/api/sign-ups': listOf('toValidate') })
    const router = await renderTheSpaAt('/super-admin/sign-ups')

    await userEvent.click(await screen.findByRole('link', { name: 'Revenir à Prospecter' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/'))
  })

  it('shows its button to a super administrator alone', async () => {
    theApiAnswers(aMember)
    await renderTheSpaAt('/catalogue')

    await screen.findByRole('button', { name: 'Nouveau' })
    expect(screen.queryByRole('link', { name: 'Super administrateur' })).not.toBeInTheDocument()
  })

  it('keeps its screens from any other member, without reading the sign-ups', async () => {
    const { read } = theApiAnswers(aMember)
    await renderTheSpaAt('/super-admin/sign-ups')

    expect(await screen.findByText('Page introuvable')).toBeInTheDocument()
    expect(read.filter((path) => path.startsWith('/api/sign-ups'))).toEqual([])
  })

  it('lists the sign-ups to validate, each with its organization, its email and its attempts', async () => {
    theApiAnswers(aSuperAdministrator, {
      '/api/sign-ups?list=toValidate': listOf('toValidate', atelierMartin, duPontFrozen),
    })
    await renderTheSpaAt('/super-admin/sign-ups')

    const martin = await screen.findByRole('listitem', { name: 'Atelier Martin' })
    expect(martin).toHaveTextContent('SARL')
    expect(martin).toHaveTextContent('julie@example.com')
    expect(martin).toHaveTextContent('2 tentatives')
    const dupont = screen.getByRole('listitem', { name: 'Dupont & Fils' })
    expect(dupont).toHaveTextContent('Gelée')
    expect(dupont).toHaveTextContent('E-mail inconnu')
  })

  it('offers each decision its links offer', async () => {
    theApiAnswers(aSuperAdministrator, {
      '/api/sign-ups?list=toValidate': listOf('toValidate', atelierMartin, duPontFrozen),
    })
    await renderTheSpaAt('/super-admin/sign-ups')

    const buttonsOf = async (name: string) =>
      within(await screen.findByRole('listitem', { name }))
        .getAllByRole('button')
        .map((button) => button.textContent)
    expect(await buttonsOf('Atelier Martin')).toEqual(['Accepter', 'Refuser', 'Geler'])
    expect(await buttonsOf('Dupont & Fils')).toEqual(['Accepter', 'Refuser'])
  })

  it.each([
    ['Accepter', 'acceptance', 'L’inscription est acceptée : le compte est ouvert.'],
    ['Refuser', 'refusal', 'L’inscription est refusée.'],
    ['Geler', 'freeze', 'L’inscription est gelée.'],
  ])('sends « %s » where its link points, then reads the list again', async (decision, path, told) => {
    const { sent, read } = theApiAnswers(aSuperAdministrator, {
      '/api/sign-ups?list=toValidate': listOf('toValidate', atelierMartin),
    })
    await renderTheSpaAt('/super-admin/sign-ups')
    const martin = await screen.findByRole('listitem', { name: 'Atelier Martin' })

    await userEvent.click(within(martin).getByRole('button', { name: decision }))

    expect(await screen.findByText(told)).toBeInTheDocument()
    expect(sent).toEqual([{ method: 'POST', path: `/api/sign-ups/${MARTIN}/${path}` }])
    await waitFor(() =>
      expect(read.filter((reading) => reading === '/api/sign-ups?list=toValidate')).toHaveLength(2),
    )
  })

  it('says when no sign-up awaits a decision', async () => {
    theApiAnswers(aSuperAdministrator, { '/api/sign-ups?list=toValidate': listOf('toValidate') })
    await renderTheSpaAt('/super-admin/sign-ups')

    expect(await screen.findByText('Aucune inscription n’attend de décision.')).toBeInTheDocument()
  })

  it('says when no sign-up was refused', async () => {
    theApiAnswers(aSuperAdministrator, { '/api/sign-ups?list=refused': listOf('refused') })
    await renderTheSpaAt('/super-admin/sign-ups/refused')

    expect(await screen.findByText('Aucune inscription refusée.')).toBeInTheDocument()
  })

  it('names a sign-up without a corporate name as such', async () => {
    const unnamed = { ...atelierMartin, organization: { corporateName: null, form: null } }
    theApiAnswers(aSuperAdministrator, { '/api/sign-ups?list=toValidate': listOf('toValidate', unnamed) })
    await renderTheSpaAt('/super-admin/sign-ups')

    expect(await screen.findByRole('listitem', { name: 'Sans raison sociale' })).toHaveTextContent(
      'julie@example.com',
    )
  })

  it('keeps every decision on a sign-up disabled while one is sent', async () => {
    theApiAnswers(aSuperAdministrator, {
      '/api/sign-ups?list=toValidate': listOf('toValidate', atelierMartin),
    })
    const answer = theApi.getMockImplementation()
    theApi.mockImplementation(async (input) =>
      (input as Request).method === 'POST'
        ? new Promise<Response>(() => {})
        : (answer as typeof fetch)(input),
    )
    await renderTheSpaAt('/super-admin/sign-ups')
    const martin = await screen.findByRole('listitem', { name: 'Atelier Martin' })

    await userEvent.click(within(martin).getByRole('button', { name: 'Accepter' }))

    for (const decision of ['Accepter', 'Refuser', 'Geler']) {
      expect(within(martin).getByRole('button', { name: decision })).toBeDisabled()
    }
  })

  it('lists the refused sign-ups apart', async () => {
    const refused = {
      ...atelierMartin,
      status: 'refused' as const,
      _links: { self: atelierMartin._links.self },
    }
    theApiAnswers(aSuperAdministrator, { '/api/sign-ups?list=refused': listOf('refused', refused) })
    await renderTheSpaAt('/super-admin/sign-ups/refused')

    const martin = await screen.findByRole('listitem', { name: 'Atelier Martin' })
    expect(martin).toHaveTextContent('Refusée')
    expect(within(martin).queryAllByRole('button')).toEqual([])
  })
})
