import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { cardTitled, isOnACard } from '@/test/cards'
import { renderInARouter } from '@/test/render-in-a-router'
import { noOrganizationClues } from '../identification'
import { AlreadyKnownOrganization } from './already-known'
import { StartProspectingForm } from './start-prospecting-form'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const GROUPE_ACME = '0190a1c0-0000-7000-8000-00000000a000'

/** Searching the organizations finds the holding "Groupe ACME". */
function theSearchFindsGroupeAcme() {
  theApi.mockImplementation(async () =>
    Response.json({
      items: [
        {
          id: GROUPE_ACME,
          name: 'Groupe ACME',
          postalCode: '67210',
          city: 'Obernai',
          possibleDuplicates: [],
        },
      ],
      _links: { self: { href: '/api/organizations', method: 'GET' } },
    }),
  )
}

/** Searching the organizations finds the holding "Groupe ACME", with its logo. */
function theSearchFindsGroupeAcmeWithItsLogo() {
  theApi.mockImplementation(async () =>
    Response.json({
      items: [
        {
          id: GROUPE_ACME,
          name: 'Groupe ACME',
          logo: { url: '/acme.png', smallUrl: '/acme-96.png', mediumUrl: '/acme-256.png' },
          possibleDuplicates: [],
        },
      ],
      _links: { self: { href: '/api/organizations', method: 'GET' } },
    }),
  )
}

const SAFRAN_IN_PARIS = {
  siret: '56208213000013',
  name: 'SAFRAN',
  address: '2 BOULEVARD DU GENERAL MARTIAL VALIN 75015 PARIS',
  activity: '70.10Z',
  closed: false,
  street: '2 BOULEVARD DU GENERAL MARTIAL VALIN',
  postalCode: '75015',
  city: 'PARIS',
  country: 'FR',
}

const searched = () => theApi.mock.calls.map(([request]) => new URL((request as Request).url).search)
const asked = () =>
  theApi.mock.calls.map(([request]) => {
    const url = new URL((request as Request).url)
    return `${url.pathname}${url.search}`
  })

function renderForm(onSubmit = vi.fn().mockResolvedValue(undefined)) {
  render(
    <QueryClientProvider client={new QueryClient()}>
      <StartProspectingForm onSubmit={onSubmit} onCancel={vi.fn()} />
    </QueryClientProvider>,
  )
  return { onSubmit, user: userEvent.setup() }
}

async function chooseTheHoldingGroupeAcme(user: ReturnType<typeof userEvent.setup>) {
  theSearchFindsGroupeAcme()
  await user.type(screen.getByLabelText(/^Holding/), 'Groupe')
  await user.click(await screen.findByRole('button', { name: /^Groupe ACME/ }))
}

afterEach(() => {
  theApi.mockReset()
})

describe('StartProspectingForm on cards', () => {
  it('lays each section on a card under its title', () => {
    renderForm()

    const fieldOnTheCard = (title: string, label: RegExp) => within(cardTitled(title)).queryByLabelText(label)

    expect(fieldOnTheCard('Identité', /^Raison sociale/)).toBeInTheDocument()
    expect(fieldOnTheCard('Coordonnées', /^E-mail/)).toBeInTheDocument()
    expect(fieldOnTheCard('Adresse', /^Ville/)).toBeInTheDocument()
    expect(fieldOnTheCard('Holding', /^Holding/)).toBeInTheDocument()
    expect(fieldOnTheCard('Observations', /^Observations/)).toBeInTheDocument()
  })

  it('puts the buttons below the cards', () => {
    renderForm()

    const lastCard = cardTitled('Observations')
    const buttons = [
      screen.getByRole('button', { name: 'Annuler' }),
      screen.getByRole('button', { name: 'Commencer à prospecter' }),
    ]

    expect(buttons.map(isOnACard)).toEqual([false, false])
    expect(buttons.map((button) => lastCard.compareDocumentPosition(button))).toEqual([
      Node.DOCUMENT_POSITION_FOLLOWING,
      Node.DOCUMENT_POSITION_FOLLOWING,
    ])
  })
})

describe('StartProspectingForm', () => {
  it('sends what is known, empty fields as null', async () => {
    const { onSubmit, user } = renderForm()

    await user.type(screen.getByLabelText('Raison sociale'), 'ACME')
    await user.type(screen.getByLabelText('Ville'), 'Paris')
    await user.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({
        legalIdentity: { corporateName: 'ACME', form: null, type: null, siret: null },
        contactDetails: { email: null, phoneNumber: null, language: null, links: [], website: null },
        address: expect.objectContaining({ city: 'Paris', street: null }),
        observations: null,
        holdingId: null,
      }),
    )
  })

  it('proposes the directory’s establishments of the name typed, with their address and their SIRET', async () => {
    const { user } = renderForm()
    theApi.mockResolvedValue(Response.json({ establishments: [SAFRAN_IN_PARIS] }))

    await user.type(screen.getByLabelText('Raison sociale'), 'Safran')
    await user.click(screen.getByRole('button', { name: 'Rechercher dans l’annuaire' }))
    const proposals = await screen.findByRole('list', { name: 'Établissements de l’annuaire' })

    expect(screen.getByRole('dialog', { name: 'Établissements de l’annuaire' })).toHaveAccessibleDescription(
      'Les établissements de l’annuaire des entreprises dont le nom ressemble à celui tapé.',
    )
    expect(asked()).toEqual(['/api/establishments?name=Safran'])
    expect(
      within(proposals)
        .getAllByRole('listitem')
        .map((proposal) => proposal.textContent),
    ).toEqual(['SAFRAN2 BOULEVARD DU GENERAL MARTIAL VALIN 75015 PARIS562 082 130 00013 · 70.10Z'])
  })

  it('fills the corporate name, the address with its country and the SIRET from the establishment chosen', async () => {
    const { onSubmit, user } = renderForm()
    theApi.mockResolvedValue(Response.json({ establishments: [SAFRAN_IN_PARIS] }))

    await user.type(screen.getByLabelText('Raison sociale'), 'Safran')
    await user.click(screen.getByRole('button', { name: 'Rechercher dans l’annuaire' }))
    await user.click(await screen.findByRole('button', { name: /562 082 130 00013/ }))
    await user.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    expect(screen.queryByRole('list', { name: 'Établissements de l’annuaire' })).not.toBeInTheDocument()
    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({
        legalIdentity: { corporateName: 'SAFRAN', form: null, type: null, siret: '56208213000013' },
        address: {
          street: '2 BOULEVARD DU GENERAL MARTIAL VALIN',
          postalCode: '75015',
          city: 'PARIS',
          country: 'FR',
        },
      }),
    )
  })

  it('shows the country of the establishment chosen', async () => {
    const { user } = renderForm()
    theApi.mockResolvedValue(Response.json({ establishments: [SAFRAN_IN_PARIS] }))

    await user.type(screen.getByLabelText('Raison sociale'), 'Safran')
    await user.click(screen.getByRole('button', { name: 'Rechercher dans l’annuaire' }))
    await user.click(await screen.findByRole('button', { name: /562 082 130 00013/ }))

    expect(screen.getByRole('combobox', { name: 'Pays' })).toHaveTextContent('France')
  })

  it('lets the member change the country of the establishment chosen', async () => {
    const { onSubmit, user } = renderForm()
    theApi.mockResolvedValue(Response.json({ establishments: [SAFRAN_IN_PARIS] }))

    await user.type(screen.getByLabelText('Raison sociale'), 'Safran')
    await user.click(screen.getByRole('button', { name: 'Rechercher dans l’annuaire' }))
    await user.click(await screen.findByRole('button', { name: /562 082 130 00013/ }))
    await user.click(screen.getByRole('combobox', { name: 'Pays' }))
    await user.click(screen.getByRole('option', { name: 'Belgique' }))
    await user.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({ address: expect.objectContaining({ city: 'PARIS', country: 'BE' }) }),
    )
  })

  it('leaves the country empty for an establishment the directory gives none', async () => {
    const { onSubmit, user } = renderForm()
    theApi.mockResolvedValue(Response.json({ establishments: [{ ...SAFRAN_IN_PARIS, country: null }] }))

    await user.type(screen.getByLabelText('Raison sociale'), 'Safran')
    await user.click(screen.getByRole('button', { name: 'Rechercher dans l’annuaire' }))
    await user.click(await screen.findByRole('button', { name: /562 082 130 00013/ }))
    await user.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({ address: expect.objectContaining({ city: 'PARIS', country: null }) }),
    )
  })

  it('sends the SIRET typed by hand', async () => {
    const { onSubmit, user } = renderForm()

    await user.type(screen.getByLabelText('Raison sociale'), 'Safran SA')
    await user.type(screen.getByLabelText(/^SIRET/), '562 082 130 00013')
    await user.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({
        legalIdentity: expect.objectContaining({ corporateName: 'Safran SA', siret: '562 082 130 00013' }),
      }),
    )
  })

  it('searches the directory only once a name is typed', () => {
    renderForm()

    expect(screen.getByRole('button', { name: 'Rechercher dans l’annuaire' })).toBeDisabled()
  })

  it('searches the directory for the name typed, without its surrounding spaces', async () => {
    const { user } = renderForm()
    theApi.mockResolvedValue(Response.json({ establishments: [] }))

    await user.type(screen.getByLabelText('Raison sociale'), '  Safran  ')
    await user.click(screen.getByRole('button', { name: 'Rechercher dans l’annuaire' }))
    await screen.findByText('L’annuaire ne connaît aucun établissement de ce nom.')

    expect(asked()).toEqual(['/api/establishments?name=Safran'])
  })

  it('does not search the directory for a name made of spaces only', async () => {
    const { user } = renderForm()

    await user.type(screen.getByLabelText('Raison sociale'), '   ')

    expect(screen.getByRole('button', { name: 'Rechercher dans l’annuaire' })).toBeDisabled()
  })

  it('leaves the organization to type when the directory does not answer', async () => {
    const { user } = renderForm()
    theApi.mockResolvedValue(
      Response.json(
        {
          title: 'Service Unavailable',
          status: 503,
          detail: 'The directory does not answer',
          reason: 'directoryUnreachable',
        },
        { status: 503, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )

    await user.type(screen.getByLabelText('Raison sociale'), 'Safran')
    await user.click(screen.getByRole('button', { name: 'Rechercher dans l’annuaire' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      /^L’annuaire des entreprises ne répond pas pour le moment\s?: réessayez plus tard, ou tapez le SIRET\.$/,
    )
  })

  it('sends the holding chosen by a search among my organizations', async () => {
    const { onSubmit, user } = renderForm()

    await user.type(screen.getByLabelText('Raison sociale'), 'ACME Est')
    await chooseTheHoldingGroupeAcme(user)
    await user.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    expect(searched()).toContain('?q=Groupe')
    expect(onSubmit).toHaveBeenCalledOnce()
    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({
        legalIdentity: expect.objectContaining({ corporateName: 'ACME Est' }),
        holdingId: GROUPE_ACME,
      }),
    )
  })

  it('invites to search the holding among my organizations', () => {
    renderForm()

    expect(screen.getByLabelText(/^Holding/)).toHaveAttribute(
      'placeholder',
      'Rechercher parmi mes organisations',
    )
  })

  it('shows each holding found with its place, to tell homonyms apart', async () => {
    const { user } = renderForm()
    theSearchFindsGroupeAcme()

    await user.type(screen.getByLabelText(/^Holding/), 'Groupe')

    const found = await screen.findByRole('button', { name: /^Groupe ACME/ })

    expect(within(found).getByText('67210 Obernai')).toBeInTheDocument()
  })

  it('shows each holding found with its logo', async () => {
    const { user } = renderForm()
    theSearchFindsGroupeAcmeWithItsLogo()

    await user.type(screen.getByLabelText(/^Holding/), 'Groupe')
    const found = await screen.findByRole('button', { name: /^Groupe ACME/ })

    expect(within(found).getByRole('presentation', { hidden: true })).toHaveAttribute('src', '/acme-96.png')
  })

  it('shows a holding found without a place by its name alone', async () => {
    const { user } = renderForm()
    theSearchFindsGroupeAcmeWithItsLogo()

    await user.type(screen.getByLabelText(/^Holding/), 'Groupe')
    const found = await screen.findByRole('button', { name: /^Groupe ACME/ })

    expect(found.textContent).toBe('Groupe ACME')
  })

  it('shows the holding chosen with its logo', async () => {
    const { user } = renderForm()
    theSearchFindsGroupeAcmeWithItsLogo()

    await user.type(screen.getByLabelText(/^Holding/), 'Groupe')
    await user.click(await screen.findByRole('button', { name: /^Groupe ACME/ }))

    expect(screen.getByRole('presentation')).toHaveAttribute('src', '/acme-96.png')
  })

  it('searches no holding before a text is typed', async () => {
    renderForm()

    await userEvent.setup().click(screen.getByLabelText(/^Holding/))

    expect(theApi).not.toHaveBeenCalled()
    expect(screen.queryByRole('list')).not.toBeInTheDocument()
  })

  it('shows the holding chosen, and sends none once it is removed', async () => {
    const { onSubmit, user } = renderForm()

    await user.type(screen.getByLabelText('Raison sociale'), 'ACME Est')
    await chooseTheHoldingGroupeAcme(user)
    expect(screen.getByText('Groupe ACME')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /^Groupe ACME/ })).not.toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: 'Retirer la holding' }))
    await user.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    expect(screen.queryByText('Groupe ACME')).not.toBeInTheDocument()
    expect(onSubmit).toHaveBeenCalledWith(expect.objectContaining({ holdingId: null }))
  })

  it('shows the refusal of the holding under its field, and keeps the rest of the form', async () => {
    const { user } = renderForm(
      vi.fn().mockRejectedValue({
        title: 'Not Found',
        status: 404,
        detail: `Organization ${GROUPE_ACME} not found`,
        violations: [],
        reason: 'unknownOrganization',
      }),
    )

    await user.type(screen.getByLabelText('Raison sociale'), 'ACME Est')
    await chooseTheHoldingGroupeAcme(user)
    await user.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    expect(await screen.findByText('Organisation introuvable.')).toBeInTheDocument()
    expect(screen.getByLabelText(/^Holding/)).toHaveAttribute('aria-invalid', 'true')
    expect(screen.getByLabelText(/^Holding/)).toHaveTextContent('Groupe ACME')
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
    expect(screen.getByLabelText('Raison sociale')).toHaveValue('ACME Est')
  })

  it('sends the links pasted and the website typed', async () => {
    const { onSubmit, user } = renderForm()

    await user.type(screen.getByLabelText('Raison sociale'), 'ACME')
    await user.type(screen.getByLabelText(/^Ajouter un lien/), 'linkedin.com/company/acme-corp{Enter}')
    await user.type(screen.getByLabelText(/^Ajouter un lien/), 'https://annuaire-xyz.com/acme')
    await user.type(screen.getByLabelText(/^Site web/), 'acme.fr')
    await user.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({
        contactDetails: expect.objectContaining({
          links: ['linkedin.com/company/acme-corp', 'https://annuaire-xyz.com/acme'],
          website: 'acme.fr',
        }),
      }),
    )
  })

  it('explains the business rule before sending', async () => {
    const { onSubmit, user } = renderForm()

    await user.type(screen.getByLabelText('Ville'), 'Paris')
    await user.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    expect(
      await screen.findByText('Renseignez au moins une raison sociale ou un e-mail.'),
    ).toBeInTheDocument()
    expect(onSubmit).not.toHaveBeenCalled()
  })

  it('shows the API violations on the nested fields', async () => {
    const { user } = renderForm(
      vi.fn().mockRejectedValue({
        title: 'Validation Failed',
        status: 422,
        detail: 'Invalid',
        violations: [
          { propertyPath: 'contactDetails.email', title: 'Cet e-mail est déjà utilisé.' },
          { propertyPath: '', title: 'Organisation refusée.' },
        ],
      }),
    )

    await user.type(screen.getByLabelText('Raison sociale'), 'ACME')
    await user.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    expect(await screen.findByText('Cet e-mail est déjà utilisé.')).toBeInTheDocument()
    expect(screen.getByLabelText('E-mail')).toHaveAttribute('aria-invalid', 'true')
    expect(screen.getByRole('alert')).toHaveTextContent('Organisation refusée.')
  })

  it('shows a refusal of the links and of the website on their fields', async () => {
    const { user } = renderForm(
      vi.fn().mockRejectedValue({
        title: 'Validation Failed',
        status: 422,
        detail: 'Invalid',
        violations: [
          { propertyPath: 'contactDetails.links', title: 'Pas une page.' },
          { propertyPath: 'contactDetails.website', title: 'Pas un site.' },
        ],
      }),
    )

    await user.type(screen.getByLabelText('Raison sociale'), 'ACME')
    await user.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    expect(await screen.findByText('Pas une page.')).toBeInTheDocument()
    expect(screen.getByLabelText(/^Ajouter un lien/)).toHaveAttribute('aria-invalid', 'true')
    expect(screen.getByLabelText(/^Site web/)).toHaveAttribute('aria-invalid', 'true')
  })

  describe('« Déjà dans votre base ? »', () => {
    const SAFRAN = '0190a1c0-0000-7000-8000-00000000a001'

    const identificationsAsked = async () =>
      Promise.all(
        theApi.mock.calls
          .map(([request]) => request as Request)
          .filter((request) => new URL(request.url).pathname === '/api/identifications')
          .map((request) => request.clone().json()),
      )

    async function renderTheFormThatWarns() {
      theApi.mockImplementation(async () =>
        Response.json({
          persons: [],
          organizations: [{ status: 'known', candidates: [{ id: SAFRAN, name: 'Safran SA' }] }],
        }),
      )
      await renderInARouter(
        <QueryClientProvider client={new QueryClient()}>
          <StartProspectingForm
            onSubmit={vi.fn()}
            onCancel={vi.fn()}
            alreadyKnown={(clues) => <AlreadyKnownOrganization clues={clues} />}
          />
        </QueryClientProvider>,
      )
      return userEvent.setup()
    }

    it('names the organization that the website typed designates, with a link to its card', async () => {
      const user = await renderTheFormThatWarns()

      await user.type(screen.getByLabelText(/^Site web/), 'safran-group.com')

      expect(await screen.findByRole('note')).toHaveTextContent('Safran SA')
      expect(screen.getByRole('link', { name: 'Safran SA' })).toHaveAttribute(
        'href',
        `/organizations/${SAFRAN}`,
      )
      expect((await identificationsAsked()).at(-1)).toEqual({
        persons: [],
        organizations: [{ ...noOrganizationClues(), website: 'safran-group.com' }],
      })
    })

    it('asks once the member pauses, not at each letter, and still lets them create', async () => {
      const user = await renderTheFormThatWarns()

      await user.type(screen.getByLabelText('Raison sociale'), 'Safran')
      await user.type(screen.getByLabelText('Ville'), 'Paris')
      const LETTERS_TYPED = 'SafranParis'.length

      expect(await screen.findByRole('note')).toBeInTheDocument()
      const asked = await identificationsAsked()
      expect(asked.at(-1)).toEqual({
        persons: [],
        organizations: [{ ...noOrganizationClues(), name: 'Safran', city: 'Paris' }],
      })
      expect(asked.length).toBeLessThan(LETTERS_TYPED / 2)
      expect(screen.getByRole('button', { name: 'Commencer à prospecter' })).toBeEnabled()
    })

    it('also takes the SIRET typed as a clue', async () => {
      const user = await renderTheFormThatWarns()

      await user.type(screen.getByLabelText(/^SIRET/), '30613890001997')

      await waitFor(async () =>
        expect((await identificationsAsked()).at(-1)).toEqual({
          persons: [],
          organizations: [{ ...noOrganizationClues(), siret: '30613890001997' }],
        }),
      )
    })

    it('also takes the e-mail and the links typed as clues', async () => {
      const user = await renderTheFormThatWarns()

      await user.type(screen.getByLabelText('E-mail'), 'contact@safran-group.com')
      await user.type(screen.getByLabelText(/^Ajouter un lien/), 'linkedin.com/company/safran{Enter}')

      await waitFor(async () =>
        expect((await identificationsAsked()).at(-1)).toEqual({
          persons: [],
          organizations: [
            {
              ...noOrganizationClues(),
              emails: ['contact@safran-group.com'],
              links: ['linkedin.com/company/safran'],
            },
          ],
        }),
      )
    })
  })
})
