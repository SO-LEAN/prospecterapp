import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { noOrganizationClues } from '@/features/organizations/identification'
import type { components } from '@/shared/api/schema'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** « Importer des organisations », on the SPA's routes: a CSV file's preview, before anything is created. */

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

type OrganizationClues = components['schemas']['OrganizationCluesInput']
type IdentificationInput = components['schemas']['IdentificationInput']

const SAFRAN = '0190a1c0-0000-7000-8000-00000000a001'
const THALES = '0190a1c0-0000-7000-8000-00000000a002'

/** The organizations my account already has, by name. */
const MY_ORGANIZATIONS: Record<string, string> = { 'Safran SA': SAFRAN, Thales: THALES }

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  _links: {
    self: { href: '/api/me', method: 'GET' },
    startProspecting: { href: '/api/organizations', method: 'POST' },
  },
}

const THE_SHELLS_READS = {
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
  '/api/me/day': {
    today: [],
    next: [],
    upcoming: 0,
    _links: { self: { href: '/api/me/day', method: 'GET' } },
  },
  '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
}

const DUPONT_LYON = '0190a1c0-0000-7000-8000-00000000a003'
const DUPONT_METZ = '0190a1c0-0000-7000-8000-00000000a004'

/** Two organizations of my account that « Dupont » may be. */
const DUPONTS = [
  { id: DUPONT_LYON, name: 'Dupont Lyon' },
  { id: DUPONT_METZ, name: 'Dupont Metz' },
]

/** My organizations' list, empty, with the links it offers. */
const anEmptySlice = (links: Record<string, { href: string; method: string }>) => ({
  items: [],
  _links: { self: { href: '/api/organizations', method: 'GET' }, ...links },
})

const DECATHLON = '0190a1c0-0000-7000-8000-00000000a005'

/** The SIRET of an organization my account already has under another name. */
const DECATHLONS_SIRET = '30613890001997'

/** My account knows an organization by its name or its SIRET, may know « Dupont », and knows no other. */
const identificationOf = ({ name, siret }: OrganizationClues) => {
  if (siret === DECATHLONS_SIRET)
    return { status: 'known', candidates: [{ id: DECATHLON, name: 'Decathlon' }] }
  const known = name ? MY_ORGANIZATIONS[name] : undefined
  if (known) return { status: 'known', candidates: [{ id: known, name }] }
  if (name === 'Dupont') return { status: 'toConfirm', candidates: DUPONTS }
  return { status: 'new', candidates: [] }
}

/**
 * The API identifies the organizations it is sent, and answers the shell's reads and the given ones, by their path. It
 * records what it is sent.
 */
function theApiIdentifies(reads: Record<string, unknown> = {}) {
  const answers: Record<string, unknown> = { ...THE_SHELLS_READS, ...reads }
  const sent: { method: string; path: string; body: unknown }[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    const body = request.method === 'POST' ? await request.clone().json() : null
    sent.push({ method: request.method, path: pathname, body })
    if (pathname === '/api/identifications') {
      const { organizations } = body as IdentificationInput
      return Response.json({ persons: [], organizations: organizations.map(identificationOf) })
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
  return sent
}

const aCsvFile = (lines: string[]) => new File([lines.join('\n')], 'organisations.csv', { type: 'text/csv' })

async function dropTheFile(file: File) {
  await userEvent.upload(await screen.findByLabelText('choisissez-le'), file)
}

const theRowOf = (name: string) => screen.findByRole('row', { name: new RegExp(name) })

afterEach(() => theApi.mockReset())

describe('importing organizations', () => {
  it('shows every line of the file, those already in my base marked so, and creates nothing', async () => {
    const sent = theApiIdentifies()
    await renderTheSpaAt('/organizations/import')

    const names = [
      'Safran SA',
      'Acme',
      'Thales',
      ...Array.from({ length: 7 }, (_, index) => `Nouvelle ${index}`),
    ]
    await dropTheFile(aCsvFile(['Raison sociale;Ville', ...names.map((name) => `${name};Paris`)]))

    expect(await screen.findAllByRole('row')).toHaveLength(1 + 10)
    const safran = await theRowOf('Safran SA')
    expect(await within(safran).findByText('Déjà dans votre base')).toBeInTheDocument()
    expect(within(safran).getByRole('link', { name: 'Safran SA' })).toHaveAttribute(
      'href',
      `/organizations/${SAFRAN}`,
    )
    expect(within(await theRowOf('Thales')).getByText('Déjà dans votre base')).toBeInTheDocument()
    expect(within(await theRowOf('Acme')).getByText('À créer')).toBeInTheDocument()
    expect(sent.filter(({ method }) => method === 'POST').map(({ path }) => path)).toEqual([
      '/api/identifications',
    ])
  })

  it('shows each line’s corporate name, city and e-mail', async () => {
    theApiIdentifies()
    await renderTheSpaAt('/organizations/import')

    await dropTheFile(aCsvFile(['Raison sociale;Ville;E-mail', 'Acme;Lyon;contact@acme.test']))

    const acme = await theRowOf('Acme')
    expect(
      within(acme)
        .getAllByRole('cell')
        .map((cell) => cell.textContent),
    ).toEqual(['2', 'Acme', 'Lyon', 'contact@acme.test', expect.any(String)])
  })

  it('says that a line is being checked until the API answers', async () => {
    theApiIdentifies()
    const neverAnswered = new Promise<Response>(() => {})
    const identifying = theApi.getMockImplementation()
    theApi.mockImplementation((input) =>
      new URL((input as Request).url).pathname === '/api/identifications'
        ? neverAnswered
        : (identifying?.(input) ?? neverAnswered),
    )
    await renderTheSpaAt('/organizations/import')

    await dropTheFile(aCsvFile(['Raison sociale', 'Acme']))

    expect(within(await theRowOf('Acme')).getByText('Vérification…')).toBeInTheDocument()
  })

  it('marks a line without a corporate name in error, with its reason, and does not identify it', async () => {
    const sent = theApiIdentifies()
    await renderTheSpaAt('/organizations/import')

    await dropTheFile(aCsvFile(['Raison sociale;Ville', ';Lyon', 'Acme;Paris']))

    const withoutName = await theRowOf('Lyon')
    expect(within(withoutName).getByText('En erreur')).toBeInTheDocument()
    expect(
      within(withoutName).getByText(/^Raison sociale\s:\sCe champ est obligatoire\.$/),
    ).toBeInTheDocument()
    expect(within(await theRowOf('Acme')).getByText('À créer')).toBeInTheDocument()
    const identified = sent.filter(({ path }) => path === '/api/identifications')
    expect(
      identified.map(({ body }) => (body as IdentificationInput).organizations.map(({ name }) => name)),
    ).toEqual([['Acme']])
  })

  it('says that a file is not a readable CSV, and shows and identifies nothing', async () => {
    const sent = theApiIdentifies()
    await renderTheSpaAt('/organizations/import')

    const aPicture = new File(
      [Uint8Array.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a, 0x00])],
      'logo.png',
    )
    await dropTheFile(aPicture)

    expect(await screen.findByRole('alert')).toHaveTextContent(
      /^Ce fichier n’est pas un CSV lisible\s: sa première ligne doit nommer les colonnes, dont «\sRaison sociale\s», et chaque ligne suivante, une organisation\.$/,
    )
    expect(screen.queryByRole('table')).not.toBeInTheDocument()
    expect(sent.map(({ path }) => path)).not.toContain('/api/identifications')
  })

  it('refuses a file of more than 1 000 lines, and shows and identifies nothing', async () => {
    const sent = theApiIdentifies()
    await renderTheSpaAt('/organizations/import')

    const names = Array.from({ length: 1_001 }, (_, index) => `Organisation ${index}`)
    await dropTheFile(aCsvFile(['Raison sociale', ...names]))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      /^Ce fichier a plus de 1 000 lignes\s: découpez-le en fichiers plus courts\.$/,
    )
    expect(screen.queryByRole('table')).not.toBeInTheDocument()
    expect(sent.map(({ path }) => path)).not.toContain('/api/identifications')
  })

  it('identifies the lines by batches of a hundred, as the API takes them', async () => {
    const sent = theApiIdentifies()
    await renderTheSpaAt('/organizations/import')

    const names = Array.from({ length: 149 }, (_, index) => `Nouvelle ${index}`)
    await dropTheFile(aCsvFile(['Raison sociale', ...names, 'Thales']))

    expect(await within(await theRowOf('Thales')).findByText('Déjà dans votre base')).toBeInTheDocument()
    expect(within(await theRowOf('Nouvelle 0')).getByText('À créer')).toBeInTheDocument()
    const identified = sent.filter(({ path }) => path === '/api/identifications')
    expect(identified.map(({ body }) => (body as IdentificationInput).organizations.length)).toEqual([
      100, 50,
    ])
  })

  it('opens from the organizations’ list, beside « Nouvelle organisation »', async () => {
    theApiIdentifies({
      '/api/organizations': anEmptySlice({
        startProspecting: { href: '/api/organizations', method: 'POST' },
      }),
    })
    await renderTheSpaAt('/organizations')

    await userEvent.click(await screen.findByRole('link', { name: 'Importer' }))

    expect(await screen.findByRole('heading', { name: 'Importer des organisations' })).toBeInTheDocument()
  })

  it('offers no import on the organizations’ list while my account may not start prospecting', async () => {
    theApiIdentifies({ '/api/organizations': anEmptySlice({}) })
    await renderTheSpaAt('/organizations')

    await screen.findByRole('heading', { name: 'Organisations' })
    expect(screen.queryByRole('link', { name: 'Importer' })).not.toBeInTheDocument()
  })

  it('offers no file to drop while my account may not start prospecting', async () => {
    theApiIdentifies({ '/api/me': { ...me, _links: { self: me._links.self } } })
    await renderTheSpaAt('/organizations/import')

    expect(await screen.findByText('Vous ne pouvez pas importer d’organisations.')).toBeInTheDocument()
    expect(screen.queryByLabelText('choisissez-le')).not.toBeInTheDocument()
  })

  it('shows a line that may already be in my base, with each organization it may be', async () => {
    theApiIdentifies()
    await renderTheSpaAt('/organizations/import')

    await dropTheFile(aCsvFile(['Raison sociale', 'Dupont']))

    const dupont = await theRowOf('Dupont')
    expect(await within(dupont).findByText('Peut-être déjà dans votre base')).toBeInTheDocument()
    expect(within(dupont).getByRole('link', { name: 'Dupont Lyon' })).toHaveAttribute(
      'href',
      `/organizations/${DUPONT_LYON}`,
    )
    expect(within(dupont).getByRole('link', { name: 'Dupont Metz' })).toHaveAttribute(
      'href',
      `/organizations/${DUPONT_METZ}`,
    )
  })

  it('marks a line whose SIRET is one of my organizations’ as already in my base', async () => {
    const sent = theApiIdentifies()
    await renderTheSpaAt('/organizations/import')

    await dropTheFile(aCsvFile(['Raison sociale;SIRET', `DECATHLON FRANCE SE;${DECATHLONS_SIRET}`]))

    const decathlon = await theRowOf('DECATHLON FRANCE SE')
    expect(await within(decathlon).findByText('Déjà dans votre base')).toBeInTheDocument()
    expect(within(decathlon).getByRole('link', { name: 'Decathlon' })).toHaveAttribute(
      'href',
      `/organizations/${DECATHLON}`,
    )
    expect(sent.find(({ path }) => path === '/api/identifications')?.body).toEqual({
      persons: [],
      organizations: [{ ...noOrganizationClues(), name: 'DECATHLON FRANCE SE', siret: DECATHLONS_SIRET }],
    })
  })
})
