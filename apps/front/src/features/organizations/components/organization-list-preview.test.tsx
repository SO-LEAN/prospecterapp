import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { mySalesCalendarIs } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { type Organization, type OrganizationInList, organizationQuery } from '../queries'
import { OrganizationListPreview } from './organization-list-preview'

const SAFRAN = '0190a1c0-0000-7000-8000-000000000101'

const safran: OrganizationInList = {
  id: SAFRAN,
  name: 'Safran SA',
  postalCode: '75015',
  city: 'Paris',
  country: 'FR',
  logo: {
    url: 'https://static.test/safran.png',
    smallUrl: 'https://static.test/safran-small.png',
    mediumUrl: 'https://static.test/safran-medium.png',
  },
  possibleDuplicates: [],
  contacts: 0,
  contactsFound: [],
  tags: { own: [], automatic: [] },
}

const itsRecord = (contactDetails: Organization['contactDetails']): Organization => ({
  id: SAFRAN,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  revision: 1,
  name: 'Safran SA',
  legalIdentity: { corporateName: 'Safran SA' },
  contactDetails,
  contactIds: [],
  possibleDuplicates: [],
  createdByAnAI: false,
  createdAt: '2026-10-15T12:30:00+00:00',
  modifiedAt: '2026-10-15T12:30:00+00:00',
  _links: { self: { href: `/api/organizations/${SAFRAN}`, method: 'GET' } },
})

/** The organization's record, already read, or still read when none is given. */
async function renderThePreview(record?: Organization, onClose = () => {}) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  mySalesCalendarIs(queryClient)
  if (record) queryClient.setQueryData(organizationQuery(SAFRAN).queryKey, record)
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <OrganizationListPreview
        organization={safran}
        gestures={<button type="button">Noter</button>}
        exchanges={<p>Ses échanges</p>}
        onClose={onClose}
      />
    </QueryClientProvider>,
  )
  return screen.getByRole('complementary', { name: 'Aperçu de Safran SA' })
}

/** A request to the API that stays pending, as a slow answer does. */
function theApiNeverAnswers() {
  vi.stubGlobal(
    'fetch',
    vi.fn<typeof globalThis.fetch>(() => new Promise(() => {})),
  )
}

afterEach(() => vi.unstubAllGlobals())

describe("an organization's preview beside the list", () => {
  it('shows its name, its logo and its locality, read from the row', async () => {
    theApiNeverAnswers()
    const preview = await renderThePreview()

    expect(within(preview).getByRole('heading', { name: 'Safran SA' })).toBeInTheDocument()
    expect(preview.querySelector('img')).toHaveAttribute('src', 'https://static.test/safran-small.png')
    expect(preview).toHaveTextContent('75015 Paris, France')
  })

  it('shows where the means to reach it go while its record is read', async () => {
    theApiNeverAnswers()
    const preview = await renderThePreview()

    expect(preview.querySelectorAll('[data-slot="skeleton"]')).toHaveLength(2)
    expect(within(preview).queryByRole('list')).not.toBeInTheDocument()
  })

  it('writes out the means to reach it that its record holds', async () => {
    const preview = await renderThePreview(
      itsRecord({
        email: 'contact@safran.test',
        phoneNumber: '+33 1 40 00 00 00',
        website: 'https://www.safran.test',
        links: [],
      }),
    )

    expect(within(preview).getByRole('link', { name: '+33 1 40 00 00 00' })).toHaveAttribute(
      'href',
      'tel:+33140000000',
    )
    expect(within(preview).getByRole('link', { name: 'contact@safran.test' })).toHaveAttribute(
      'href',
      'mailto:contact@safran.test',
    )
    expect(within(preview).getByRole('link', { name: 'www.safran.test' })).toHaveAttribute(
      'href',
      'https://www.safran.test',
    )
  })

  it('writes out no means its record lacks', async () => {
    const preview = await renderThePreview(itsRecord({ links: [] }))

    expect(
      within(preview)
        .queryAllByRole('link')
        .map((link) => link.textContent),
    ).toEqual(['Ouvrir la fiche ↵'])
  })

  it('shows the gestures and the exchanges the page gives it', async () => {
    const preview = await renderThePreview(itsRecord({ links: [] }))

    expect(within(preview).getByRole('button', { name: 'Noter' })).toBeInTheDocument()
    expect(preview).toHaveTextContent('Ses échanges')
  })

  it('opens the card of the organization', async () => {
    const preview = await renderThePreview(itsRecord({ links: [] }))

    expect(within(preview).getByRole('link', { name: 'Ouvrir la fiche' })).toHaveAttribute(
      'href',
      `/organizations/${SAFRAN}`,
    )
  })

  it('closes', async () => {
    const onClose = vi.fn()
    const preview = await renderThePreview(itsRecord({ links: [] }), onClose)

    await userEvent.click(within(preview).getByRole('button', { name: 'Fermer l’aperçu' }))

    expect(onClose).toHaveBeenCalledOnce()
  })
})
