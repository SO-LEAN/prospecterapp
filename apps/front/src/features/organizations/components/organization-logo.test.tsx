import { QueryClient, QueryClientProvider, useSuspenseQuery } from '@tanstack/react-query'
import { render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Suspense } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { tileOf } from '@/shared/lib/tile'
import { type Organization, organizationQuery } from '../queries'
import { OrganizationLogo } from './organization-logo'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ACME = '0190a1c0-0000-7000-8000-000000000001'

const LOGO = {
  url: 'https://static.test/organizations/acme.png',
  smallUrl: 'https://static.test/small/organizations/acme.png',
  mediumUrl: 'https://static.test/medium/organizations/acme.png',
}

const CHANGE_LOGO = { href: `/api/organizations/${ACME}/logo`, method: 'POST' }
const REMOVE_LOGO = { href: `/api/organizations/${ACME}/logo`, method: 'DELETE' }

const anOrganization = (organization: Partial<Organization> = {}): Organization => ({
  id: ACME,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  revision: 1,
  name: 'Acme Corp',
  legalIdentity: { corporateName: 'Acme Corp' },
  contactDetails: { links: [] },
  contactIds: [],
  possibleDuplicates: [],
  createdByAnAI: false,
  createdAt: '2026-10-15T12:30:00+00:00',
  modifiedAt: '2026-10-15T12:30:00+00:00',
  _links: { self: { href: `/api/organizations/${ACME}`, method: 'GET' } },
  ...organization,
})

function TheLogoOfTheOrganization() {
  const { data: organization } = useSuspenseQuery(organizationQuery(ACME))

  return <OrganizationLogo organization={organization} />
}

function renderTheLogo(organization: Organization) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  queryClient.setQueryData(organizationQuery(ACME).queryKey, organization)
  render(
    <QueryClientProvider client={queryClient}>
      <Suspense>
        <TheLogoOfTheOrganization />
      </Suspense>
    </QueryClientProvider>,
  )
  return userEvent.setup()
}

const sentTo = (method: string) =>
  theApi.mock.calls
    .map(([sent]) => sent as Request)
    .find(
      (sent) => sent.method === method && new URL(sent.url).pathname === `/api/organizations/${ACME}/logo`,
    )

const theFileInputOf = (dialog: HTMLElement) => dialog.querySelector('input[type="file"]') as HTMLInputElement

/** The avatar in the header, which opens the change: the dialog it opens hides it from the roles. */
const theTriggerOfTheChange = () => document.querySelector('[aria-haspopup="dialog"]')

const aPng = () => new File(['png'], 'acme.png', { type: 'image/png' })

describe("the organization's logo in its card's header", () => {
  it('shows the initials on the tile of the organization, without a logo', () => {
    renderTheLogo(anOrganization())

    expect(screen.getByText('AC').parentElement).toHaveClass(...tileOf(ACME).split(' '))
  })

  it('shows its logo in place of the initials', () => {
    renderTheLogo(anOrganization({ logo: LOGO }))

    expect(document.querySelector(`img[src="${LOGO.mediumUrl}"]`)).toBeInTheDocument()
    expect(screen.queryByText('AC')).not.toBeInTheDocument()
  })

  it('offers no change to a member who may not change it', () => {
    renderTheLogo(anOrganization({ logo: LOGO }))

    expect(screen.queryByRole('button')).not.toBeInTheDocument()
  })

  it('adds a logo from a click on the initials', async () => {
    const user = renderTheLogo(
      anOrganization({ _links: { self: anOrganization()._links.self, changeLogo: CHANGE_LOGO } }),
    )
    theApi.mockResolvedValue(
      Response.json(
        anOrganization({
          logo: LOGO,
          _links: { self: anOrganization()._links.self, changeLogo: CHANGE_LOGO },
        }),
      ),
    )

    await user.click(screen.getByRole('button', { name: 'Ajouter un logo' }))
    await user.upload(theFileInputOf(screen.getByRole('dialog')), aPng())

    expect(((await sentTo('POST')?.formData())?.get('file') as Blob | null)?.size).toBe(aPng().size)
    await waitFor(() =>
      expect(theTriggerOfTheChange()).toContainElement(
        document.querySelector(`img[src="${LOGO.mediumUrl}"]`),
      ),
    )
    expect(theTriggerOfTheChange()).toHaveAccessibleName('Changer le logo')
  })

  it('offers no removal to a member the organization does not offer it to', async () => {
    const user = renderTheLogo(
      anOrganization({ logo: LOGO, _links: { self: anOrganization()._links.self, changeLogo: CHANGE_LOGO } }),
    )

    await user.click(screen.getByRole('button', { name: 'Changer le logo' }))

    expect(
      within(screen.getByRole('dialog')).queryByRole('button', { name: 'Supprimer' }),
    ).not.toBeInTheDocument()
  })

  it('removes the logo from a click on it', async () => {
    const user = renderTheLogo(
      anOrganization({
        logo: LOGO,
        _links: { self: anOrganization()._links.self, changeLogo: CHANGE_LOGO, removeLogo: REMOVE_LOGO },
      }),
    )
    theApi.mockResolvedValue(Response.json(anOrganization()))

    await user.click(screen.getByRole('button', { name: 'Changer le logo' }))
    await user.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Supprimer' }))

    expect(sentTo('DELETE')).toBeDefined()
    expect(await screen.findByText('AC')).toBeInTheDocument()
  })
})
