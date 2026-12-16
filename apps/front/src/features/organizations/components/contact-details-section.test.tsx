import { QueryClient, QueryClientProvider, useSuspenseQuery } from '@tanstack/react-query'
import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Suspense } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { TooltipProvider } from '@/shared/ui/tooltip'
import { expectEachLabelBesideItsInvitation } from '@/test/details'
import { expectTheFieldsInOneColumn } from '@/test/form-columns'
import { type Organization, organizationQuery } from '../queries'
import { ContactDetailsSection } from './contact-details-section'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ACME = '0190a1c0-0000-7000-8000-000000000001'
const ITS_PAGE = {
  source: 'linkedInCompany',
  identifier: 'acme-corp',
  address: 'https://www.linkedin.com/company/acme-corp',
}
const ITS_SITE = 'https://www.acme.fr'

const anOrganization = (organization: Partial<Organization> = {}): Organization => ({
  id: ACME,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  revision: 1,
  name: 'ACME',
  legalIdentity: { corporateName: 'ACME', siret: null },
  contactDetails: { links: [] },
  contactIds: [],
  possibleDuplicates: [],
  createdByAnAI: false,
  createdAt: '2026-10-15T12:30:00+00:00',
  modifiedAt: '2026-10-15T12:30:00+00:00',
  _links: {
    self: { href: `/api/organizations/${ACME}`, method: 'GET' },
    changeContactDetails: { href: `/api/organizations/${ACME}/contact-details`, method: 'PATCH' },
  },
  ...organization,
})

function TheContactDetailsOfTheOrganization() {
  const { data: organization } = useSuspenseQuery(organizationQuery(ACME))

  return <ContactDetailsSection organization={organization} />
}

function renderTheSection(organization: Organization) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  queryClient.setQueryData(organizationQuery(ACME).queryKey, organization)
  render(
    <QueryClientProvider client={queryClient}>
      <TooltipProvider>
        <Suspense>
          <TheContactDetailsOfTheOrganization />
        </Suspense>
      </TooltipProvider>
    </QueryClientProvider>,
  )
  return userEvent.setup()
}

const requestTo = (path: string) =>
  theApi.mock.calls.map(([sent]) => sent as Request).find((sent) => new URL(sent.url).pathname === path)

const sentTo = async (path: string) => requestTo(path)?.json()

const revisionSentTo = (path: string) =>
  new URL(requestTo(path)?.url ?? 'http://none').searchParams.get('revision')

async function openTheContactDetails(user: ReturnType<typeof userEvent.setup>) {
  await user.click(screen.getByRole('button', { name: /^Modifier.*Coordonnées$/ }))
}

const aRefusal = (propertyPath: string, reason: string, context: Record<string, string> = {}) =>
  Response.json(
    {
      title: 'Validation Failed',
      status: 422,
      violations: [{ propertyPath, title: reason, reason, context }],
    },
    { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
  )

describe('the contact details of an organization', () => {
  it('invites the member to add each missing value, and the invitation opens the contact details', async () => {
    const user = renderTheSection(anOrganization())

    expectEachLabelBesideItsInvitation([
      ['E-mail', 'Ajouter un e-mail'],
      ['Téléphone', 'Ajouter un téléphone'],
      ['Pays de la langue', 'Choisir le pays de la langue'],
      ['Liens', 'Ajouter un lien'],
      ['Site web', 'Ajouter un site web'],
    ])
    await user.click(screen.getByRole('button', { name: 'Ajouter un téléphone' }))

    expect(screen.getByLabelText(/^Téléphone/)).toBeInTheDocument()
  })

  it.each([
    ['Ajouter un e-mail', /^E-mail/],
    ['Ajouter un téléphone', /^Téléphone/],
    ['Choisir le pays de la langue', /^Pays de la langue/],
    ['Ajouter un lien', /^Ajouter un lien/],
    ['Ajouter un site web', /^Site web/],
  ])('opens the contact details from « %s » with the cursor in its field', async (invitation, field) => {
    const user = renderTheSection(anOrganization())

    await user.click(screen.getByRole('button', { name: invitation }))

    await waitFor(() => expect(screen.getByLabelText(field)).toHaveFocus())
  })

  it('shows only dashes for the values it lacks when the organization offers no change', () => {
    renderTheSection(
      anOrganization({ _links: { self: { href: `/api/organizations/${ACME}`, method: 'GET' } } }),
    )

    expect(screen.queryByRole('button', { name: /^Ajouter|^Choisir/ })).not.toBeInTheDocument()
    expect(screen.getAllByText('—')).toHaveLength(5)
  })

  it('shows its links and its website, each opened in a new tab', () => {
    renderTheSection(anOrganization({ contactDetails: { links: [ITS_PAGE], website: ITS_SITE } }))

    expect(screen.getByRole('link', { name: /linkedin\.com\/company\/acme-corp$/ })).toHaveAttribute(
      'href',
      ITS_PAGE.address,
    )
    expect(screen.getByRole('link', { name: 'www.acme.fr' })).toHaveAttribute('href', ITS_SITE)
    expect(screen.getByRole('link', { name: 'www.acme.fr' })).toHaveAttribute('target', '_blank')
  })

  it('notes the links pasted and the website typed with its contact details', async () => {
    const user = renderTheSection(anOrganization())
    theApi.mockResolvedValue(
      Response.json(anOrganization({ contactDetails: { links: [ITS_PAGE], website: ITS_SITE } })),
    )

    await openTheContactDetails(user)
    await user.type(screen.getByLabelText(/^Ajouter un lien/), 'linkedin.com/company/acme-corp{Enter}')
    await user.type(screen.getByLabelText(/^Site web/), 'acme.fr')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await sentTo(`/api/organizations/${ACME}/contact-details`)).toEqual({
      email: null,
      phoneNumber: null,
      language: null,
      links: ['linkedin.com/company/acme-corp'],
      website: 'acme.fr',
    })
  })

  it('saves on the revision the organization was read at, sent as the query parameter', async () => {
    const user = renderTheSection(anOrganization({ revision: 7 }))
    theApi.mockResolvedValue(Response.json(anOrganization({ revision: 8 })))

    await openTheContactDetails(user)
    await user.type(screen.getByLabelText(/^Site web/), 'acme.fr')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await screen.findByRole('button', { name: /^Modifier.*Coordonnées$/ })
    expect(revisionSentTo(`/api/organizations/${ACME}/contact-details`)).toBe('7')
    expect(await sentTo(`/api/organizations/${ACME}/contact-details`)).not.toHaveProperty('revision')
  })

  it('tells the member the organization changed since they opened it, to reload it', async () => {
    const user = renderTheSection(anOrganization())
    theApi.mockResolvedValue(
      Response.json(
        { title: 'Someone else changed this since it was read', status: 409, reason: 'changedMeanwhile' },
        { status: 409, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )

    await openTheContactDetails(user)
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByText(/rechargez-la, puis recommencez/)).toBeInTheDocument()
  })

  it('shows a link another organization of the account has on the links, naming that organization', async () => {
    const user = renderTheSection(anOrganization())
    theApi.mockResolvedValue(aRefusal('links', 'referenceAlreadyUsed', { holder: 'ACME Lyon' }))

    await openTheContactDetails(user)
    await user.type(screen.getByLabelText(/^Ajouter un lien/), 'linkedin.com/company/acme-corp{Enter}')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByText('Ce lien est déjà celui d’ACME Lyon.')).toBeInTheDocument()
    expect(screen.getByLabelText(/^Ajouter un lien/)).toHaveAttribute('aria-invalid', 'true')
  })

  it('shows a website of the domain of another organization of the account on its field, naming that organization', async () => {
    const user = renderTheSection(anOrganization())
    theApi.mockResolvedValue(aRefusal('website', 'websiteAlreadyUsed', { organization: 'ACME Lyon' }))

    await openTheContactDetails(user)
    await user.type(screen.getByLabelText(/^Site web/), 'acme.fr/blog')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByText('Ce site est du domaine de celui d’ACME Lyon.')).toBeInTheDocument()
    expect(screen.getByLabelText(/^Site web/)).toHaveAttribute('aria-invalid', 'true')
  })

  it('says a profile of a person is no link of an organization', async () => {
    const user = renderTheSection(anOrganization())
    theApi.mockResolvedValue(
      aRefusal('links', 'referenceOfAnotherKind', { source: 'malt', designates: 'person' }),
    )

    await openTheContactDetails(user)
    await user.type(screen.getByLabelText(/^Ajouter un lien/), 'https://www.malt.fr/profile/ada{Enter}')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(
      await screen.findByText('Un profil Malt désigne une personne, pas une organisation.'),
    ).toBeInTheDocument()
  })

  it.each([
    ['notAWebAddress', {}, 'Ce n’est pas l’adresse d’une page web.'],
    [
      'unrecognizedPage',
      { host: 'linkedin.com' },
      'Cette page de linkedin.com ne désigne ni une personne ni une organisation.',
    ],
    ['tooManyLinks', { max: '5' }, 'Une fiche a 5 liens au plus.'],
  ])('says why a link is refused: %s', async (reason, context, words) => {
    const user = renderTheSection(anOrganization())
    theApi.mockResolvedValue(aRefusal('links', reason, context))

    await openTheContactDetails(user)
    await user.type(screen.getByLabelText(/^Ajouter un lien/), 'https://example.test{Enter}')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByText(words)).toBeInTheDocument()
  })

  it('says what is no address of a website', async () => {
    const user = renderTheSection(anOrganization())
    theApi.mockResolvedValue(aRefusal('website', 'invalidWebsite'))

    await openTheContactDetails(user)
    await user.type(screen.getByLabelText(/^Site web/), 'acme')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByText('Ce n’est pas l’adresse d’un site web.')).toBeInTheDocument()
  })

  it('lays its fields in one column, to fit the rail', async () => {
    const user = renderTheSection(anOrganization())

    await openTheContactDetails(user)

    expectTheFieldsInOneColumn()
  })
})
