import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { Button } from '@/shared/ui/button'
import { Toaster } from '@/shared/ui/sonner'
import { type Organization, organizationQuery } from '../queries'
import { DirectoryRevision } from './directory-revision'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const SAFRAN = '0190a1c0-0000-7000-8000-000000000001'
const ITS_SIRET = '56208213000013'

const anOrganization = (organization: Partial<Organization> = {}): Organization => ({
  id: SAFRAN,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  revision: 3,
  name: 'Safran',
  legalIdentity: { corporateName: 'Safran', siret: ITS_SIRET },
  contactDetails: { links: [] },
  contactIds: [],
  possibleDuplicates: [],
  createdByAnAI: false,
  createdAt: '2026-10-15T12:30:00+00:00',
  modifiedAt: '2026-10-15T12:30:00+00:00',
  _links: {
    self: { href: `/api/organizations/${SAFRAN}`, method: 'GET' },
    compareWithDirectory: { href: `/api/organizations/${SAFRAN}/directory-comparison`, method: 'GET' },
    reviseFromDirectory: { href: `/api/organizations/${SAFRAN}/directory-revision`, method: 'POST' },
    searchEstablishments: { href: `/api/organizations/${SAFRAN}/establishments`, method: 'GET' },
  },
  ...organization,
})

const SAFRAN_IN_PARIS = {
  siret: ITS_SIRET,
  name: 'SAFRAN',
  address: '2 BOULEVARD DU GENERAL 75015 PARIS',
  activity: '70.10Z',
  closed: false,
  street: '2 BOULEVARD DU GENERAL',
  postalCode: '75015',
  city: 'PARIS',
  country: 'FR',
}

const aComparison = (establishment = SAFRAN_IN_PARIS) => ({
  establishment,
  fields: [
    { field: 'corporateName', inProspecter: 'Safran', inDirectory: 'SAFRAN', difference: 'caseOnly' },
    { field: 'legalForm', inProspecter: null, inDirectory: 'SA', difference: 'toAdd' },
    { field: 'siret', inProspecter: ITS_SIRET, inDirectory: ITS_SIRET, difference: 'none' },
    {
      field: 'address',
      inProspecter: '10 rue de Lyon 75012 Paris',
      inDirectory: '2 BOULEVARD DU GENERAL 75015 PARIS',
      difference: 'toReplace',
    },
  ],
})

type Answer = () => Response | Promise<Response>
type Answers = { comparison?: Answer; establishments?: Answer; revision?: Answer }

function theApiAnswers({ comparison, establishments, revision }: Answers) {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL((input as Request).url)
    const answer = pathname.endsWith('/directory-comparison')
      ? comparison
      : pathname.endsWith('/establishments')
        ? establishments
        : pathname.endsWith('/directory-revision')
          ? revision
          : undefined
    return answer ? answer() : new Response(null, { status: 404 })
  })
}

function renderTheRevision(organization: Organization) {
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  queryClient.setQueryData(organizationQuery(SAFRAN).queryKey, organization)
  const onOpenChange = vi.fn()
  render(
    <QueryClientProvider client={queryClient}>
      <DirectoryRevision organization={organization} open onOpenChange={onOpenChange} />
      <Toaster />
    </QueryClientProvider>,
  )
  return { user: userEvent.setup(), queryClient, onOpenChange }
}

/** The dialog as the card's menu opens it: closed, then opened by the member, as many times as they like. */
function TheMenuOpening({ organization }: { organization: Organization }) {
  const [open, setOpen] = useState(false)

  return (
    <>
      <Button onClick={() => setOpen(true)}>Ouvrir</Button>
      <DirectoryRevision organization={organization} open={open} onOpenChange={setOpen} />
    </>
  )
}

const requestsTo = (path: string) =>
  theApi.mock.calls.map(([sent]) => sent as Request).filter((sent) => new URL(sent.url).pathname === path)

describe('updating an organization from the directory', () => {
  it('checks what is to add or replace, leaves what differs only by case unchecked, and folds what is up to date', async () => {
    theApiAnswers({ comparison: () => Response.json(aComparison()) })
    renderTheRevision(anOrganization())

    expect(await screen.findByRole('checkbox', { name: /Forme juridique/ })).toBeChecked()
    expect(screen.getByRole('checkbox', { name: /Adresse/ })).toBeChecked()
    expect(screen.getByRole('checkbox', { name: /Raison sociale/ })).not.toBeChecked()
    expect(screen.getByText('Ajouter')).toBeInTheDocument()
    expect(screen.getByText('Remplacer')).toBeInTheDocument()
    expect(screen.getByText('Identique à la casse près')).toBeInTheDocument()
    expect(screen.queryByRole('checkbox', { name: /SIRET/ })).not.toBeInTheDocument()
    expect(screen.getByText('1 champ déjà à jour')).toBeInTheDocument()
  })

  it('strikes the value a checked field replaces', async () => {
    theApiAnswers({ comparison: () => Response.json(aComparison()) })
    renderTheRevision(anOrganization())

    expect((await screen.findByText('10 rue de Lyon 75012 Paris')).tagName).toBe('DEL')
  })

  it('compares the organization with the establishment of its SIRET', async () => {
    theApiAnswers({ comparison: () => Response.json(aComparison()) })
    renderTheRevision(anOrganization())

    await screen.findByRole('checkbox', { name: /Adresse/ })

    expect(requestsTo(`/api/organizations/${SAFRAN}/directory-comparison`)).toHaveLength(1)
    expect(requestsTo(`/api/organizations/${SAFRAN}/establishments`)).toHaveLength(0)
  })

  it('counts the changes on its button, and disables it when nothing is checked', async () => {
    theApiAnswers({ comparison: () => Response.json(aComparison()) })
    const { user } = renderTheRevision(anOrganization())

    expect(await screen.findByRole('button', { name: 'Appliquer 2 modifications' })).toBeEnabled()
    await user.click(screen.getByRole('checkbox', { name: /Forme juridique/ }))
    expect(screen.getByRole('button', { name: 'Appliquer 1 modification' })).toBeEnabled()
    await user.click(screen.getByRole('checkbox', { name: /Adresse/ }))

    expect(screen.getByRole('button', { name: 'Appliquer 0 modification' })).toBeDisabled()
  })

  it('warns that the establishment has closed', async () => {
    theApiAnswers({ comparison: () => Response.json(aComparison({ ...SAFRAN_IN_PARIS, closed: true })) })
    renderTheRevision(anOrganization())

    expect(await screen.findByText('Cet établissement est fermé.')).toBeInTheDocument()
  })

  it('without a SIRET, lists the establishments first, then compares with the one chosen', async () => {
    theApiAnswers({
      establishments: () => Response.json({ establishments: [SAFRAN_IN_PARIS] }),
      comparison: () => Response.json(aComparison()),
    })
    const { user } = renderTheRevision(
      anOrganization({ legalIdentity: { corporateName: 'Safran', siret: null } }),
    )

    await user.click(await screen.findByRole('button', { name: /2 BOULEVARD DU GENERAL 75015 PARIS/ }))

    await screen.findByRole('checkbox', { name: /Adresse/ })
    const [compared] = requestsTo(`/api/organizations/${SAFRAN}/directory-comparison`)
    expect(new URL(compared?.url ?? 'http://none').searchParams.get('siret')).toBe(ITS_SIRET)
  })

  it('sends the checked fields with the values of the directory, on the revision read, and sums up what changed', async () => {
    const revised = anOrganization({
      legalIdentity: { corporateName: 'Safran', form: 'SA', siret: ITS_SIRET },
    })
    theApiAnswers({
      comparison: () => Response.json(aComparison()),
      revision: () => Response.json(revised),
    })
    const { user, queryClient, onOpenChange } = renderTheRevision(anOrganization())

    await user.click(await screen.findByRole('button', { name: 'Appliquer 2 modifications' }))

    await waitFor(() => expect(onOpenChange).toHaveBeenCalledWith(false))
    const [sent] = requestsTo(`/api/organizations/${SAFRAN}/directory-revision`)
    expect(new URL(sent?.url ?? 'http://none').searchParams.get('revision')).toBe('3')
    expect(await sent?.json()).toEqual({
      corporateName: null,
      form: 'SA',
      siret: null,
      address: { street: '2 BOULEVARD DU GENERAL', postalCode: '75015', city: 'PARIS', country: 'FR' },
    })
    expect(queryClient.getQueryData(organizationQuery(SAFRAN).queryKey)).toEqual(revised)
    expect(
      await screen.findByText('Mise à jour depuis l’annuaire : forme juridique et adresse.'),
    ).toBeInTheDocument()
  })

  it('says that the directory does not answer, and changes nothing', async () => {
    theApiAnswers({
      comparison: () =>
        Response.json(
          { title: 'Service Unavailable', status: 503, reason: 'directoryUnreachable', violations: [] },
          { status: 503, headers: { 'Content-Type': 'application/problem+json' } },
        ),
    })
    renderTheRevision(anOrganization())

    expect(await screen.findByText(/L’annuaire des entreprises ne répond pas/)).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Appliquer/ })).not.toBeInTheDocument()
  })

  it('no longer strikes the value of a field the member unchecks', async () => {
    theApiAnswers({ comparison: () => Response.json(aComparison()) })
    const { user } = renderTheRevision(anOrganization())

    await user.click(await screen.findByRole('checkbox', { name: /Adresse/ }))

    expect(screen.getByText('10 rue de Lyon 75012 Paris').tagName).not.toBe('DEL')
  })

  it('says nothing of the fields up to date when every field differs', async () => {
    const [corporateName, legalForm, , address] = aComparison().fields
    theApiAnswers({
      comparison: () => Response.json({ ...aComparison(), fields: [corporateName, legalForm, address] }),
    })
    renderTheRevision(anOrganization())

    await screen.findByRole('checkbox', { name: /Adresse/ })

    expect(screen.queryByText(/déjà à jour/)).not.toBeInTheDocument()
  })

  it('disables its button while the changes are sent', async () => {
    theApiAnswers({ comparison: () => Response.json(aComparison()), revision: () => new Promise(() => {}) })
    const { user } = renderTheRevision(anOrganization())

    await user.click(await screen.findByRole('button', { name: 'Appliquer 2 modifications' }))

    expect(screen.getByRole('button', { name: 'Appliquer 2 modifications' })).toBeDisabled()
  })

  it('sends no address when the member unchecks it', async () => {
    theApiAnswers({
      comparison: () => Response.json(aComparison()),
      revision: () => Response.json(anOrganization()),
    })
    const { user, onOpenChange } = renderTheRevision(anOrganization())

    await user.click(await screen.findByRole('checkbox', { name: /Adresse/ }))
    await user.click(screen.getByRole('button', { name: 'Appliquer 1 modification' }))

    await waitFor(() => expect(onOpenChange).toHaveBeenCalledWith(false))
    const [sent] = requestsTo(`/api/organizations/${SAFRAN}/directory-revision`)
    expect(await sent?.json()).toEqual({ corporateName: null, form: 'SA', siret: null, address: null })
  })

  it('without a SIRET, lists the establishments again when the member opens it again', async () => {
    theApiAnswers({
      establishments: () => Response.json({ establishments: [SAFRAN_IN_PARIS] }),
      comparison: () => Response.json(aComparison()),
    })
    const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    render(
      <QueryClientProvider client={queryClient}>
        <TheMenuOpening
          organization={anOrganization({ legalIdentity: { corporateName: 'Safran', siret: null } })}
        />
      </QueryClientProvider>,
    )
    const user = userEvent.setup()
    await user.click(screen.getByRole('button', { name: 'Ouvrir' }))
    await user.click(await screen.findByRole('button', { name: /2 BOULEVARD DU GENERAL 75015 PARIS/ }))
    await user.click(await screen.findByRole('button', { name: 'Annuler' }))

    await user.click(screen.getByRole('button', { name: 'Ouvrir' }))

    expect(
      await screen.findByRole('button', { name: /2 BOULEVARD DU GENERAL 75015 PARIS/ }),
    ).toBeInTheDocument()
    expect(screen.queryByRole('checkbox')).not.toBeInTheDocument()
  })

  it('says that the server cannot be reached', async () => {
    theApiAnswers({ comparison: () => Promise.reject(new TypeError('Failed to fetch')) })
    renderTheRevision(anOrganization())

    expect(
      await screen.findByText('Impossible de joindre le serveur. Vérifiez votre connexion.'),
    ).toBeInTheDocument()
  })
})
