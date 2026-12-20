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
  twoFactorRequired: false,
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

/**
 * My account knows an organization by its name or its SIRET, may know « Dupont », and knows no other. It also knows
 * the organizations created since, by their name.
 */
const identificationAmong =
  (created: Record<string, string>) =>
  ({ name, siret }: OrganizationClues) => {
    if (siret === DECATHLONS_SIRET)
      return { status: 'known', candidates: [{ id: DECATHLON, name: 'Decathlon' }] }
    const known = name ? (MY_ORGANIZATIONS[name] ?? created[name]) : undefined
    if (known) return { status: 'known', candidates: [{ id: known, name }] }
    if (name === 'Dupont') return { status: 'toConfirm', candidates: DUPONTS }
    return { status: 'new', candidates: [] }
  }

type StartProspectingInput = components['schemas']['StartProspectingInput']

/** The id the API gives the organization it creates in nth place. */
const theCreatedId = (nth: number) => `0190a1c0-0000-7000-8000-00000000b${String(nth).padStart(3, '0')}`

/**
 * The API identifies the organizations it is sent, creates those it is asked to, unless it refuses them by their
 * name, and answers the shell's reads and the given ones, by their path. It records what it is sent.
 */
function theApiIdentifies(reads: Record<string, unknown> = {}, refusals: Record<string, unknown> = {}) {
  const answers: Record<string, unknown> = { ...THE_SHELLS_READS, ...reads }
  const sent: { method: string; path: string; body: unknown }[] = []
  const created: Record<string, string> = {}
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    const body = request.method === 'POST' ? await request.clone().json() : null
    sent.push({ method: request.method, path: pathname, body })
    if (pathname === '/api/identifications') {
      const { organizations } = body as IdentificationInput
      return Response.json({ persons: [], organizations: organizations.map(identificationAmong(created)) })
    }
    if (pathname === '/api/organizations' && request.method === 'POST') {
      const name = (body as StartProspectingInput).legalIdentity?.corporateName ?? ''
      if (refusals[name]) return Response.json(refusals[name], { status: 422 })
      const id = theCreatedId(Object.keys(created).length + 1)
      created[name] = id
      return Response.json({ id, name }, { status: 201 })
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
  return sent
}

/** The API's refusal of an organization whose SIRET is Decathlon's. */
const SIRET_ALREADY_USED = {
  type: 'about:blank',
  title: 'Validation failed',
  status: 422,
  detail: 'legalIdentity.siret: This SIRET is already used.',
  reason: 'siretAlreadyUsed',
  violations: [
    {
      propertyPath: 'legalIdentity.siret',
      title: 'This SIRET is already used.',
      reason: 'siretAlreadyUsed',
      context: { organization: 'Decathlon' },
    },
  ],
}

/** The corporate names that the API was asked to create, in the order it was asked. */
const theCreatedNames = (sent: { method: string; path: string; body: unknown }[]) =>
  sent
    .filter(({ method, path }) => method === 'POST' && path === '/api/organizations')
    .map(({ body }) => (body as StartProspectingInput).legalIdentity?.corporateName)

/** Validates the import once every line is checked. */
async function validateTheImport() {
  const validation = await screen.findByRole('button', { name: 'Valider l’import' })
  await vi.waitFor(() => expect(validation).toBeEnabled())
  await userEvent.click(validation)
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

  it('sends one creation per line to create, and none for a line already in my base', async () => {
    const sent = theApiIdentifies()
    await renderTheSpaAt('/organizations/import')
    const names = [
      'Safran SA',
      'Acme',
      'Thales',
      ...Array.from({ length: 7 }, (_, index) => `Nouvelle ${index}`),
    ]
    await dropTheFile(aCsvFile(['Raison sociale;Ville', ...names.map((name) => `${name};Paris`)]))

    await validateTheImport()

    expect(await screen.findByRole('status')).toHaveTextContent(/créées/)
    expect(theCreatedNames(sent)).toEqual([
      'Acme',
      ...Array.from({ length: 7 }, (_, index) => `Nouvelle ${index}`),
    ])
  })

  it('says how many organizations were created, ignored and in error', async () => {
    theApiIdentifies()
    await renderTheSpaAt('/organizations/import')
    const names = [
      'Safran SA',
      'Acme',
      'Thales',
      ...Array.from({ length: 7 }, (_, index) => `Nouvelle ${index}`),
    ]
    await dropTheFile(aCsvFile(['Raison sociale;Ville', ...names.map((name) => `${name};Paris`)]))

    await validateTheImport()

    expect(await screen.findByRole('status')).toHaveTextContent(
      /^Import terminé\s:\s8 organisations créées, 2 ignorées, 0 en erreur\.$/,
    )
  })

  it('marks a line that the API refuses in error, with the refusal’s reason, and creates the others', async () => {
    const sent = theApiIdentifies({}, { Acme: SIRET_ALREADY_USED })
    await renderTheSpaAt('/organizations/import')
    await dropTheFile(aCsvFile(['Raison sociale', 'Acme', 'Beta']))

    await validateTheImport()

    expect(await screen.findByRole('status')).toHaveTextContent(
      /^Import terminé\s:\s1 organisation créée, 0 ignorée, 1 en erreur\.$/,
    )
    const acme = await theRowOf('Acme')
    expect(within(acme).getByText('En erreur')).toBeInTheDocument()
    expect(within(acme).getByText(/^Ce SIRET est déjà celui de Decathlon\.$/)).toBeInTheDocument()
    expect(theCreatedNames(sent)).toEqual(['Acme', 'Beta'])
  })

  it('counts a line without a corporate name in error, and creates the others', async () => {
    const sent = theApiIdentifies()
    await renderTheSpaAt('/organizations/import')
    await dropTheFile(aCsvFile(['Raison sociale;Ville', ';Lyon', 'Acme;Paris']))

    await validateTheImport()

    expect(await screen.findByRole('status')).toHaveTextContent(
      /^Import terminé\s:\s1 organisation créée, 0 ignorée, 1 en erreur\.$/,
    )
    expect(within(await theRowOf('Lyon')).getByText('En erreur')).toBeInTheDocument()
    expect(theCreatedNames(sent)).toEqual(['Acme'])
  })

  it('creates once an organization that two lines of the file name, and ignores the second line', async () => {
    const sent = theApiIdentifies()
    await renderTheSpaAt('/organizations/import')
    await dropTheFile(aCsvFile(['Raison sociale', 'Acme', 'Acme']))
    expect(
      await within(screen.getAllByRole('row')[2] as HTMLElement).findByText('À créer'),
    ).toBeInTheDocument()

    await validateTheImport()

    expect(await screen.findByRole('status')).toHaveTextContent(
      /^Import terminé\s:\s1 organisation créée, 1 ignorée, 0 en erreur\.$/,
    )
    expect(theCreatedNames(sent)).toEqual(['Acme'])
  })

  it('sends the creations one after the other', async () => {
    const sent = theApiIdentifies()
    const identifyingAndCreating = theApi.getMockImplementation()
    const neverAnswered = new Promise<Response>(() => {})
    theApi.mockImplementation(async (input) => {
      const request = input as Request
      const answer = identifyingAndCreating?.(input) ?? neverAnswered
      return request.method === 'POST' && new URL(request.url).pathname === '/api/organizations'
        ? answer.then(() => neverAnswered)
        : answer
    })
    await renderTheSpaAt('/organizations/import')
    await dropTheFile(aCsvFile(['Raison sociale', 'Acme', 'Beta']))

    await validateTheImport()

    await vi.waitFor(() => expect(theCreatedNames(sent)).toEqual(['Acme']))
    await new Promise((resolve) => setTimeout(resolve, 50))
    expect(theCreatedNames(sent)).toEqual(['Acme'])
  })

  it('offers to validate the import only once every line is checked', async () => {
    theApiIdentifies()
    const identifying = theApi.getMockImplementation()
    const neverAnswered = new Promise<Response>(() => {})
    theApi.mockImplementation((input) =>
      new URL((input as Request).url).pathname === '/api/identifications'
        ? neverAnswered
        : (identifying?.(input) ?? neverAnswered),
    )
    await renderTheSpaAt('/organizations/import')

    await dropTheFile(aCsvFile(['Raison sociale', 'Acme']))

    expect(await screen.findByRole('button', { name: 'Valider l’import' })).toBeDisabled()
  })

  it('says that the import runs, and offers no second validation meanwhile', async () => {
    theApiIdentifies()
    const identifyingAndCreating = theApi.getMockImplementation()
    const neverAnswered = new Promise<Response>(() => {})
    theApi.mockImplementation(async (input) => {
      const request = input as Request
      return request.method === 'POST' && new URL(request.url).pathname === '/api/organizations'
        ? neverAnswered
        : (identifyingAndCreating?.(input) ?? neverAnswered)
    })
    await renderTheSpaAt('/organizations/import')
    await dropTheFile(aCsvFile(['Raison sociale', 'Acme']))

    await validateTheImport()

    expect(await screen.findByRole('button', { name: 'Import en cours…' })).toBeDisabled()
  })

  it('offers no second validation of the same file once its import is done', async () => {
    theApiIdentifies()
    await renderTheSpaAt('/organizations/import')
    await dropTheFile(aCsvFile(['Raison sociale', 'Acme']))

    await validateTheImport()

    await screen.findByRole('status')
    expect(
      screen.queryByRole('button', { name: /^(Valider l’import|Import en cours…)$/ }),
    ).not.toBeInTheDocument()
  })

  it('marks a created line so, with a link to its organization’s card', async () => {
    theApiIdentifies()
    await renderTheSpaAt('/organizations/import')
    await dropTheFile(aCsvFile(['Raison sociale', 'Acme']))

    await validateTheImport()

    const acme = await theRowOf('Acme')
    expect(await within(acme).findByText('Créée')).toBeInTheDocument()
    expect(within(acme).getByRole('link', { name: 'Acme' })).toHaveAttribute(
      'href',
      `/organizations/${theCreatedId(1)}`,
    )
  })

  it('marks a line that could not reach the API in error, and creates the others', async () => {
    const sent = theApiIdentifies()
    const identifyingAndCreating = theApi.getMockImplementation()
    theApi.mockImplementation(async (input) => {
      const request = input as Request
      const body = request.method === 'POST' ? await request.clone().json() : null
      if (
        new URL(request.url).pathname === '/api/organizations' &&
        body?.legalIdentity?.corporateName === 'Acme'
      ) {
        throw new TypeError('Failed to fetch')
      }
      return (identifyingAndCreating as typeof globalThis.fetch)(input)
    })
    await renderTheSpaAt('/organizations/import')
    await dropTheFile(aCsvFile(['Raison sociale', 'Acme', 'Beta']))

    await validateTheImport()

    expect(await screen.findByRole('status')).toHaveTextContent(
      /^Import terminé\s:\s1 organisation créée, 0 ignorée, 1 en erreur\.$/,
    )
    expect(
      within(await theRowOf('Acme')).getByText('Impossible de joindre le serveur. Vérifiez votre connexion.'),
    ).toBeInTheDocument()
    expect(theCreatedNames(sent)).toEqual(['Beta'])
  })

  it('tells why a line is refused on the line only, without a toast', async () => {
    theApiIdentifies({}, { Acme: SIRET_ALREADY_USED })
    await renderTheSpaAt('/organizations/import')
    await dropTheFile(aCsvFile(['Raison sociale', 'Acme']))

    await validateTheImport()

    await screen.findByRole('status')
    expect(screen.getAllByText(/^Ce SIRET est déjà celui de Decathlon\.$/)).toHaveLength(1)
  })

  it('offers to validate the import of another file dropped once an import is done', async () => {
    theApiIdentifies()
    await renderTheSpaAt('/organizations/import')
    await dropTheFile(aCsvFile(['Raison sociale', 'Acme']))
    await validateTheImport()
    await screen.findByRole('status')

    await dropTheFile(aCsvFile(['Raison sociale', 'Beta']))

    expect(await screen.findByRole('button', { name: 'Valider l’import' })).toBeInTheDocument()
    expect(screen.queryByRole('status')).not.toBeInTheDocument()
  })

  it('ignores a line that may already be in my base, and creates nothing for it', async () => {
    const sent = theApiIdentifies()
    await renderTheSpaAt('/organizations/import')
    await dropTheFile(aCsvFile(['Raison sociale', 'Dupont']))

    await validateTheImport()

    expect(await screen.findByRole('status')).toHaveTextContent(
      /^Import terminé\s:\s0 organisation créée, 1 ignorée, 0 en erreur\.$/,
    )
    expect(theCreatedNames(sent)).toEqual([])
  })

  it('marks the second line naming an organization the import created as already in my base', async () => {
    theApiIdentifies()
    await renderTheSpaAt('/organizations/import')
    await dropTheFile(aCsvFile(['Raison sociale', 'Acme', 'Acme']))

    await validateTheImport()

    await screen.findByRole('status')
    const secondAcme = screen.getAllByRole('row')[2] as HTMLElement
    expect(within(secondAcme).getByText('Déjà dans votre base')).toBeInTheDocument()
    expect(within(secondAcme).getByRole('link', { name: 'Acme' })).toHaveAttribute(
      'href',
      `/organizations/${theCreatedId(1)}`,
    )
  })

  it('sends a line’s organization as the creation form sends it', async () => {
    const sent = theApiIdentifies()
    await renderTheSpaAt('/organizations/import')
    await dropTheFile(
      aCsvFile([
        'Raison sociale;Forme juridique;E-mail;Site web;Rue;Code postal;Ville;Pays;Observations',
        'Acme;SAS;contact@acme.test;https://acme.test;12 rue de la Paix;75002;Paris;France;Rencontrée au salon',
      ]),
    )

    await validateTheImport()

    await screen.findByRole('status')
    expect(sent.find(({ method, path }) => method === 'POST' && path === '/api/organizations')?.body).toEqual(
      {
        legalIdentity: { corporateName: 'Acme', form: 'SAS', type: null, siret: null },
        contactDetails: {
          email: 'contact@acme.test',
          phoneNumber: null,
          language: null,
          links: [],
          website: 'https://acme.test',
        },
        address: { street: '12 rue de la Paix', postalCode: '75002', city: 'Paris', country: 'FR' },
        observations: 'Rencontrée au salon',
        holdingId: null,
      },
    )
  })
})
