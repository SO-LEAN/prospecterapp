import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { SignUpReview } from '@/features/sign-ups/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'
import { scrollingTheListsByHand, theEndIsInView } from '@/test/the-end-of-a-list'

/** The super administrator's mode (ADR 0262): the sign-ups they validate, refuse or freeze, apart from Prospecter. */

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

const theSession = vi.hoisted(() => ({
  accessToken: vi.fn<() => Promise<string | null>>(async () => 'an access token'),
  renewedAccessToken: async () => null,
  signOut: async () => {},
  signOutEverywhere: async () => {},
}))

vi.mock('@/shared/auth/session', () => ({ session: theSession }))

const aMember: Account = {
  name: { firstName: 'Claire', lastName: 'Rousseau' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'SOLEAN IT' } },
  twoFactorRequired: false,
  _links: { self: { href: '/api/me', method: 'GET' } },
}

/** My account leads a super administrator, and nobody else, to the sign-ups and the school holidays. */
const aSuperAdministrator: Account = {
  ...aMember,
  _links: {
    ...aMember._links,
    signUps: { href: '/api/sign-ups', method: 'GET' },
    synchronizeSchoolHolidays: { href: '/api/school-holidays/synchronize', method: 'POST' },
  },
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
    attach: { href: `/api/sign-ups/${MARTIN}/attachment`, method: 'POST' },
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

const SOLEAN_IT = '01900000-0000-7000-8000-0000000000a1'
const ACME = '01900000-0000-7000-8000-0000000000a2'

/** The accounts a sign-up may be attached to, the newest first. */
const theAccounts = {
  items: [
    { id: ACME, corporateName: 'ACME' },
    { id: SOLEAN_IT, corporateName: 'SOLEAN IT' },
  ],
  _links: { self: { href: '/api/accounts', method: 'GET' } },
}

/** The API serves my account, the shell's reads and the given answers, by path and query or by `POST <path>`. */
function theApiAnswers(me: Account, answers: Record<string, unknown> = {}) {
  const sent: Sent[] = []
  const bodies: unknown[] = []
  const read: string[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const url = new URL(request.url)
    if (request.method !== 'GET') {
      sent.push({ method: request.method, path: url.pathname })
      bodies.push(
        await request
          .clone()
          .json()
          .catch(() => null),
      )
      const answer = answers[`${request.method} ${url.pathname}`]
      if (typeof answer === 'function') return answer()
      return Response.json(answer ?? {})
    }
    read.push(`${url.pathname}${url.search}`)
    const answered: Record<string, unknown | (() => Response)> = {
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
    const answer = answered[`${url.pathname}${url.search}`] ?? answered[url.pathname]
    if (typeof answer === 'function') return answer()
    return Response.json(answer ?? { items: [], toDos: [], contactsToAttach: [], _links: {} })
  })
  return { sent, bodies, read }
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
    ).toEqual(['Inscriptions à valider', 'Inscriptions refusées', 'Vacances scolaires'])
    expect(screen.queryByRole('button', { name: 'Nouveau' })).not.toBeInTheDocument()
  })

  it('sends an anonymous visitor to sign in, then back to the mode', async () => {
    theApiAnswers(aSuperAdministrator)
    theSession.accessToken.mockResolvedValueOnce(null)
    const router = await renderTheSpaAt('/super-admin/sign-ups')

    await waitFor(() => expect(router.state.location.pathname).toBe('/auth/sign-in'))
    expect(router.state.location.search).toEqual({ returnTo: '/super-admin/sign-ups' })
  })

  it('opens on the sign-ups to validate', async () => {
    theApiAnswers(aSuperAdministrator, { '/api/sign-ups': listOf('toValidate') })
    const router = await renderTheSpaAt('/catalogue')

    await router.navigate({ to: '/super-admin' })

    await waitFor(() => expect(router.state.location.pathname).toBe('/super-admin/sign-ups'))
    expect(router.history.location.state.__TSR_index, 'Back leaves the mode').toBe(1)
    expect(
      await screen.findByRole('heading', { level: 1, name: 'Inscriptions à valider' }),
    ).toBeInTheDocument()
    expect(
      screen.getByText('Les inscriptions dont l’e-mail est confirmé, les plus anciennes d’abord.'),
    ).toBeInTheDocument()
  })

  it('offers to sign out when my account cannot be read', async () => {
    theApiAnswers(aSuperAdministrator, {
      '/api/me': () => Response.json({ title: 'Internal Server Error', status: 500 }, { status: 500 }),
    })
    await renderTheSpaAt('/super-admin/sign-ups')

    expect(await screen.findByRole('button', { name: 'Se déconnecter' })).toBeInTheDocument()
  })

  it('marks the menu’s entry of the page shown, and moves from one list to the other', async () => {
    const refused = {
      ...atelierMartin,
      status: 'refused' as const,
      _links: { self: atelierMartin._links.self },
    }
    theApiAnswers(aSuperAdministrator, {
      '/api/sign-ups?list=toValidate': listOf('toValidate', duPontFrozen),
      '/api/sign-ups?list=refused': listOf('refused', refused),
    })
    await renderTheSpaAt('/super-admin/sign-ups')
    await screen.findByRole('listitem', { name: 'Dupont & Fils' })

    await userEvent.click(screen.getByRole('link', { name: 'Inscriptions refusées' }))

    await screen.findByRole('heading', { level: 1, name: 'Inscriptions refusées' })
    expect(screen.queryByRole('listitem', { name: 'Dupont & Fils' })).not.toBeInTheDocument()
    expect(await screen.findByRole('listitem', { name: 'Atelier Martin' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Inscriptions refusées' })).toHaveAttribute(
      'aria-current',
      'page',
    )
    expect(screen.getByRole('link', { name: 'Inscriptions à valider' })).not.toHaveAttribute('aria-current')
  })

  it('tells a failure to read the sign-ups, and reads them again on request', async () => {
    let readings = 0
    theApiAnswers(aSuperAdministrator, {
      '/api/sign-ups?list=toValidate': () =>
        ++readings === 1
          ? Response.json({ title: 'Internal Server Error', status: 500 }, { status: 500 })
          : Response.json(listOf('toValidate', atelierMartin)),
    })
    await renderTheSpaAt('/super-admin/sign-ups')

    await userEvent.click(await screen.findByRole('button', { name: 'Réessayer' }))

    expect(await screen.findByRole('listitem', { name: 'Atelier Martin' })).toBeInTheDocument()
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

  describe('the bubble on its button', () => {
    /** The app's staleTime: a mount does not read the count again, only a decision that marks it stale does. */
    const AS_FRESH_AS_IN_THE_APP = 30_000
    const counting = (count: number) => ({
      count,
      _links: { self: { href: '/api/sign-ups/awaiting-validation', method: 'GET' } },
    })

    it('counts the sign-ups awaiting validation', async () => {
      theApiAnswers(aSuperAdministrator, { '/api/sign-ups/awaiting-validation': counting(3) })
      await renderTheSpaAt('/catalogue')

      const button = await screen.findByRole('link', {
        name: 'Super administrateur, 3 inscriptions en attente',
      })
      expect(within(button).getByText('3')).toBeInTheDocument()
    })

    it('names its button in one label, since a browser puts a space before the bubble’s own text', async () => {
      theApiAnswers(aSuperAdministrator, { '/api/sign-ups/awaiting-validation': counting(1) })
      await renderTheSpaAt('/catalogue')

      const button = await screen.findByRole('link', { name: /^Super administrateur.*attente$/ })
      expect(button).toHaveAttribute('aria-label', 'Super administrateur, 1 inscription en attente')
    })

    it('shows no bubble while nothing awaits validation', async () => {
      const { read } = theApiAnswers(aSuperAdministrator, {
        '/api/sign-ups/awaiting-validation': counting(0),
      })
      await renderTheSpaAt('/catalogue')

      await waitFor(() => expect(read).toContain('/api/sign-ups/awaiting-validation'))
      const button = await screen.findByRole('link', { name: 'Super administrateur' })
      expect(within(button).queryByText('0')).not.toBeInTheDocument()
    })

    it('reads no count for another member', async () => {
      const { read } = theApiAnswers(aMember)
      await renderTheSpaAt('/catalogue')

      await screen.findByRole('button', { name: 'Nouveau' })
      expect(read).not.toContain('/api/sign-ups/awaiting-validation')
    })

    it('counts one fewer once a decision is taken in the mode', async () => {
      let decided = false
      theApiAnswers(aSuperAdministrator, {
        '/api/sign-ups/awaiting-validation': () => Response.json(counting(decided ? 2 : 3)),
        '/api/sign-ups?list=toValidate': listOf('toValidate', atelierMartin),
        [`POST /api/sign-ups/${MARTIN}/freeze`]: { ...atelierMartin, status: 'frozen' },
      })
      const router = await renderTheSpaAt('/catalogue')
      router.options.context.queryClient.setDefaultOptions({
        queries: { staleTime: AS_FRESH_AS_IN_THE_APP, retry: false },
      })
      await screen.findByRole('link', { name: 'Super administrateur, 3 inscriptions en attente' })
      await router.navigate({ to: '/super-admin/sign-ups' })
      const martin = await screen.findByRole('listitem', { name: 'Atelier Martin' })

      decided = true
      await userEvent.click(within(martin).getByRole('button', { name: 'Geler' }))
      await screen.findByText('L’inscription est gelée.')
      await userEvent.click(screen.getByRole('link', { name: 'Revenir à Prospecter' }))

      expect(
        await screen.findByRole('link', { name: 'Super administrateur, 2 inscriptions en attente' }),
      ).toBeInTheDocument()
    })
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
    expect(within(martin).getByText('SARL')).toHaveClass('text-muted-foreground')
    expect(martin).toHaveTextContent('julie@example.com')
    expect(martin).toHaveTextContent('julie@example.com · Inscrite le jeu. 10 déc. · 2 tentatives')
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
    expect(await buttonsOf('Atelier Martin')).toEqual(['Accepter', 'Rattacher', 'Refuser', 'Geler'])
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
    expect(read.filter((reading) => reading === '/api/me')).toHaveLength(1)
  })

  describe('attaching a sign-up to an account', () => {
    it('sends the account and the roles chosen where its link points, then reads the list again', async () => {
      const { sent, bodies, read } = theApiAnswers(aSuperAdministrator, {
        '/api/sign-ups?list=toValidate': listOf('toValidate', atelierMartin),
        '/api/accounts': theAccounts,
      })
      await renderTheSpaAt('/super-admin/sign-ups')
      const martin = await screen.findByRole('listitem', { name: 'Atelier Martin' })

      await userEvent.click(within(martin).getByRole('button', { name: 'Rattacher' }))
      const dialog = await screen.findByRole('dialog', { name: 'Rattacher Atelier Martin à un compte' })
      await userEvent.click(within(dialog).getByRole('combobox', { name: 'Compte' }))
      await userEvent.click(await screen.findByRole('option', { name: 'SOLEAN IT' }))
      await userEvent.click(within(dialog).getByRole('checkbox', { name: 'Prospecteur' }))
      await userEvent.click(within(dialog).getByRole('checkbox', { name: 'Administrateur' }))
      await userEvent.click(within(dialog).getByRole('button', { name: 'Rattacher' }))

      expect(
        await screen.findByText('L’inscription est rattachée : la personne est membre du compte.'),
      ).toBeInTheDocument()
      expect(sent).toEqual([{ method: 'POST', path: `/api/sign-ups/${MARTIN}/attachment` }])
      expect(bodies).toEqual([{ account: SOLEAN_IT, roles: ['prospector', 'administrator'] }])
      await waitFor(() =>
        expect(read.filter((reading) => reading === '/api/sign-ups?list=toValidate')).toHaveLength(2),
      )
      expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    })

    it.each([
      ['a role', ['Compte'], 'Choisissez au moins un rôle.'],
      ['an account', ['Prospecteur'], 'Choisissez un compte.'],
    ])('asks for %s before sending anything', async (_missing, chosen, asked) => {
      const { sent } = theApiAnswers(aSuperAdministrator, {
        '/api/sign-ups?list=toValidate': listOf('toValidate', atelierMartin),
        '/api/accounts': theAccounts,
      })
      await renderTheSpaAt('/super-admin/sign-ups')
      const martin = await screen.findByRole('listitem', { name: 'Atelier Martin' })
      await userEvent.click(within(martin).getByRole('button', { name: 'Rattacher' }))
      const dialog = await screen.findByRole('dialog', { name: 'Rattacher Atelier Martin à un compte' })

      if (chosen.includes('Compte')) {
        await userEvent.click(within(dialog).getByRole('combobox', { name: 'Compte' }))
        await userEvent.click(await screen.findByRole('option', { name: 'ACME' }))
      }
      if (chosen.includes('Prospecteur')) {
        await userEvent.click(within(dialog).getByRole('checkbox', { name: 'Prospecteur' }))
      }
      await userEvent.click(within(dialog).getByRole('button', { name: 'Rattacher' }))

      expect(await within(dialog).findByText(asked)).toBeInTheDocument()
      expect(sent).toEqual([])
    })

    it('offers the accounts of the next slice on request', async () => {
      theApiAnswers(aSuperAdministrator, {
        '/api/sign-ups?list=toValidate': listOf('toValidate', atelierMartin),
        '/api/accounts': {
          items: [theAccounts.items[0]],
          _links: {
            self: { href: '/api/accounts', method: 'GET' },
            next: { href: `/api/accounts?after=${ACME}`, method: 'GET' },
          },
        },
        [`/api/accounts?after=${ACME}`]: { items: [theAccounts.items[1]], _links: theAccounts._links },
      })
      await renderTheSpaAt('/super-admin/sign-ups')
      const martin = await screen.findByRole('listitem', { name: 'Atelier Martin' })
      await userEvent.click(within(martin).getByRole('button', { name: 'Rattacher' }))
      const dialog = await screen.findByRole('dialog', { name: 'Rattacher Atelier Martin à un compte' })

      await userEvent.click(await within(dialog).findByRole('button', { name: 'Afficher plus de comptes' }))
      await waitFor(() =>
        expect(
          within(dialog).queryByRole('button', { name: 'Afficher plus de comptes' }),
        ).not.toBeInTheDocument(),
      )
      await userEvent.click(within(dialog).getByRole('combobox', { name: 'Compte' }))

      expect(screen.getAllByRole('option').map((option) => option.textContent)).toEqual(['ACME', 'SOLEAN IT'])
    })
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

    for (const decision of ['Accepter', 'Rattacher', 'Refuser', 'Geler']) {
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

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Inscriptions refusées' }),
    ).toBeInTheDocument()
    expect(
      screen.getByText(
        'Une personne refusée peut se réinscrire avec le même e-mail : son inscription revient alors à valider.',
      ),
    ).toBeInTheDocument()
    const martin = await screen.findByRole('listitem', { name: 'Atelier Martin' })
    expect(martin).toHaveTextContent('Refusée')
    expect(within(martin).queryAllByRole('button')).toEqual([])
  })

  describe('slice by slice', () => {
    scrollingTheListsByHand()

    it('reads the next slice once the end of the list is in view', async () => {
      const after = MARTIN
      theApiAnswers(aSuperAdministrator, {
        '/api/sign-ups?list=toValidate': {
          items: [atelierMartin],
          _links: {
            self: { href: '/api/sign-ups?list=toValidate', method: 'GET' },
            next: { href: `/api/sign-ups?list=toValidate&after=${after}`, method: 'GET' },
          },
        },
        [`/api/sign-ups?list=toValidate&after=${after}`]: listOf('toValidate', duPontFrozen),
      })
      await renderTheSpaAt('/super-admin/sign-ups')
      await screen.findByRole('listitem', { name: 'Atelier Martin' })

      theEndIsInView(true)

      expect(await screen.findByRole('listitem', { name: 'Dupont & Fils' })).toBeInTheDocument()
    })

    it('reads the next slice once the keyboard reaches the last sign-up', async () => {
      theApiAnswers(aSuperAdministrator, {
        '/api/sign-ups?list=toValidate': {
          items: [atelierMartin],
          _links: {
            self: { href: '/api/sign-ups?list=toValidate', method: 'GET' },
            next: { href: `/api/sign-ups?list=toValidate&after=${MARTIN}`, method: 'GET' },
          },
        },
        [`/api/sign-ups?list=toValidate&after=${MARTIN}`]: listOf('toValidate', duPontFrozen),
      })
      await renderTheSpaAt('/super-admin/sign-ups')
      const martin = await screen.findByRole('listitem', { name: 'Atelier Martin' })

      within(martin).getByRole('button', { name: 'Accepter' }).focus()

      expect(await screen.findByRole('listitem', { name: 'Dupont & Fils' })).toBeInTheDocument()
    })
  })

  describe('the school holidays', () => {
    it('synchronizes them with the National Education at once', async () => {
      const { sent } = theApiAnswers(aSuperAdministrator, {
        'POST /api/school-holidays/synchronize': () => new Response(null, { status: 204 }),
      })
      await renderTheSpaAt('/super-admin/school-holidays')

      expect(await screen.findByRole('heading', { level: 1, name: 'Vacances scolaires' })).toBeInTheDocument()
      expect(
        screen.getByText(
          'Le calendrier de vente de chaque compte montre les vacances scolaires publiées par l’Éducation nationale. Elles sont reprises tous les six mois ; synchronisez-les dès qu’une nouvelle année scolaire est publiée.',
        ),
      ).toBeInTheDocument()
      await userEvent.click(screen.getByRole('button', { name: 'Synchroniser les vacances scolaires' }))

      expect(await screen.findByText('Les vacances scolaires sont synchronisées.')).toBeInTheDocument()
      expect(sent).toEqual([{ method: 'POST', path: '/api/school-holidays/synchronize' }])
    })

    it('says the last holidays stay when the National Education does not answer', async () => {
      theApiAnswers(aSuperAdministrator, {
        'POST /api/school-holidays/synchronize': () =>
          Response.json(
            {
              title: 'Service Unavailable',
              status: 503,
              detail: 'The National Education’s school calendar does not answer for now',
              reason: 'schoolCalendarUnreachable',
            },
            { status: 503 },
          ),
      })
      await renderTheSpaAt('/super-admin/school-holidays')

      await userEvent.click(
        await screen.findByRole('button', { name: 'Synchroniser les vacances scolaires' }),
      )

      expect(
        await screen.findByText(
          'L’Éducation nationale ne répond pas pour le moment : les dernières vacances scolaires restent, réessayez plus tard.',
        ),
      ).toBeInTheDocument()
    })

    it('are no page for a super administrator whose account does not offer them', async () => {
      const { synchronizeSchoolHolidays: _, ...links } = aSuperAdministrator._links
      theApiAnswers({ ...aSuperAdministrator, _links: links })
      await renderTheSpaAt('/super-admin/school-holidays')

      expect(await screen.findByText('Page introuvable')).toBeInTheDocument()
      expect(
        screen.queryByRole('button', { name: 'Synchroniser les vacances scolaires' }),
      ).not.toBeInTheDocument()
    })

    it('are not in the menu of a super administrator whose account does not offer them', async () => {
      const { synchronizeSchoolHolidays: _, ...links } = aSuperAdministrator._links
      theApiAnswers({ ...aSuperAdministrator, _links: links }, { '/api/sign-ups': listOf('toValidate') })
      await renderTheSpaAt('/super-admin/sign-ups')

      const menu = await screen.findByRole('navigation', { name: 'Menu du super administrateur' })
      expect(within(menu).queryByRole('link', { name: 'Vacances scolaires' })).not.toBeInTheDocument()
    })
  })
})
