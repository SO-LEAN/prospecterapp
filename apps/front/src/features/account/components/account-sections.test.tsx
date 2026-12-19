import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { type ReactNode, Suspense } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { Toaster } from '@/shared/ui/sonner'
import { UNDO_TOAST_DURATION_MS } from '@/shared/ui/undo-toast'
import { expectEachLabelBesideItsInvitation } from '@/test/details'
import type { Account } from '../mutations'
import { accountQuery, signInQuery } from '../queries'
import {
  ContactDetailsSection,
  LoginEmailSection,
  MyOrganizationAddressSection,
  MyOrganizationIdentitySection,
  MyOrganizationLogoSection,
  NameSection,
  PictureSection,
} from './account-sections'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

afterEach(() => theApi.mockReset())

/** A new account: none of my values given yet, every change offered. */
const myNewAccount: Account = {
  name: { firstName: null, lastName: null },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: null, form: null }, address: null, location: null },
  _links: {
    self: { href: '/api/me', method: 'GET' },
    changeMyName: { href: '/api/me/name', method: 'PATCH' },
    changeMyContactDetails: { href: '/api/me/contact-details', method: 'PATCH' },
    reviseMyOrganizationIdentity: { href: '/api/me/organization/legal-identity', method: 'PATCH' },
    relocateMyOrganization: { href: '/api/me/organization/address', method: 'PATCH' },
  },
}

let theCache: QueryClient

/** My account as the cache keeps it once a change answered. */
const myAccountKept = () => theCache.getQueryData(accountQuery().queryKey)

function renderTheSection(section: ReactNode) {
  theCache = new QueryClient()
  render(<QueryClientProvider client={theCache}>{section}</QueryClientProvider>)
  return userEvent.setup()
}

describe('my account’s sections', () => {
  it('invite me to add my contact details, and the invitation opens them', async () => {
    const user = renderTheSection(<ContactDetailsSection account={myNewAccount} />)

    expectEachLabelBesideItsInvitation([
      ['Téléphone', 'Ajouter un téléphone'],
      ['Pays de la langue', 'Choisir le pays de la langue'],
      ['Liens', 'Ajouter un lien'],
    ])
    await user.click(screen.getByRole('button', { name: 'Ajouter un téléphone' }))

    expect(screen.getByLabelText(/^Téléphone/)).toBeInTheDocument()
  })

  it('invite me to add my name, and the invitation opens it', async () => {
    const user = renderTheSection(<NameSection account={myNewAccount} />)

    expectEachLabelBesideItsInvitation([
      ['Prénom', 'Ajouter le prénom'],
      ['Nom', 'Ajouter le nom'],
    ])
    await user.click(screen.getByRole('button', { name: 'Ajouter le prénom' }))

    expect(screen.getByLabelText(/^Prénom/)).toBeInTheDocument()
  })

  it('invite me to add my organization’s identity, and the invitation opens it', async () => {
    const user = renderTheSection(<MyOrganizationIdentitySection account={myNewAccount} />)

    expectEachLabelBesideItsInvitation([
      ['Raison sociale', 'Ajouter la raison sociale'],
      ['Forme juridique', 'Ajouter la forme juridique'],
    ])
    await user.click(screen.getByRole('button', { name: 'Ajouter la forme juridique' }))

    expect(screen.getByLabelText(/^Forme juridique/)).toBeInTheDocument()
  })

  it('invite me to add my organization’s address, and the invitation opens it', async () => {
    const user = renderTheSection(<MyOrganizationAddressSection account={myNewAccount} />)

    await user.click(screen.getByRole('button', { name: 'Ajouter une adresse' }))

    expect(screen.getByLabelText('Rue')).toBeInTheDocument()
  })

  it.each([
    ['Ajouter un téléphone', /^Téléphone/, <ContactDetailsSection key="details" account={myNewAccount} />],
    [
      'Choisir le pays de la langue',
      /^Pays de la langue/,
      <ContactDetailsSection key="details" account={myNewAccount} />,
    ],
    ['Ajouter un lien', /^Ajouter un lien/, <ContactDetailsSection key="details" account={myNewAccount} />],
    ['Ajouter le prénom', /^Prénom/, <NameSection key="name" account={myNewAccount} />],
    ['Ajouter le nom', /^Nom/, <NameSection key="name" account={myNewAccount} />],
    [
      'Ajouter la raison sociale',
      /^Raison sociale/,
      <MyOrganizationIdentitySection key="identity" account={myNewAccount} />,
    ],
    [
      'Ajouter la forme juridique',
      /^Forme juridique/,
      <MyOrganizationIdentitySection key="identity" account={myNewAccount} />,
    ],
  ])('open from « %s » with the cursor in its field', async (invitation, field, section) => {
    const user = renderTheSection(section)

    await user.click(screen.getByRole('button', { name: invitation }))

    await waitFor(() => expect(screen.getByLabelText(field)).toHaveFocus())
  })
})

/** My account, with the email I sign in with. */
const myAccountWithMyEmail: Account = {
  ...myNewAccount,
  contactDetails: { ...myNewAccount.contactDetails, email: 'ada@solean-it.test' },
}

const myAccountToChange: Account = {
  ...myNewAccount,
  _links: {
    ...myNewAccount._links,
    changeMyPicture: { href: '/api/me/picture', method: 'POST' },
    changeMyOrganizationLogo: { href: '/api/me/organization/logo', method: 'POST' },
  },
}

const mySignIn = {
  loginEmail: 'ada@solean-it.test',
  _links: {
    self: { href: '/api/me/sign-in', method: 'GET' },
    changeMyLoginEmail: { href: '/api/me/sign-in/login-email', method: 'PATCH' },
  },
}

const theRequestSent = () => theApi.mock.calls[0]?.[0] as Request

/** The command sent, as the API reads it. */
async function sent() {
  const request = theRequestSent()

  return { path: new URL(request.url).pathname, method: request.method, body: await request.clone().json() }
}

/** The size of the file sent, and where. */
async function theFileSent() {
  const request = theRequestSent()
  const file = (await request.clone().formData()).get('file') as File | null

  return { path: new URL(request.url).pathname, method: request.method, size: file?.size }
}

const aPng = () => new File(['png'], 'me.png', { type: 'image/png' })

const theFileInput = () => document.querySelector('input[type="file"]') as HTMLInputElement

function renderMyLoginEmail() {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  queryClient.setQueryData(signInQuery().queryKey, mySignIn)
  render(
    <QueryClientProvider client={queryClient}>
      <Suspense>
        <LoginEmailSection />
      </Suspense>
    </QueryClientProvider>,
  )
  return userEvent.setup()
}

describe('my account’s changes', () => {
  it('change my picture where my account’s link points', async () => {
    theApi.mockResolvedValue(Response.json(myAccountToChange))
    const user = renderTheSection(<PictureSection account={myAccountToChange} />)

    await user.upload(theFileInput(), aPng())

    await vi.waitFor(() => expect(theApi).toHaveBeenCalled())
    expect(await theFileSent()).toEqual({ path: '/api/me/picture', method: 'POST', size: aPng().size })
    await waitFor(() => expect(myAccountKept()).toEqual(myAccountToChange))
  })

  it('change my organization’s logo where my account’s link points', async () => {
    theApi.mockResolvedValue(Response.json(myAccountToChange))
    const user = renderTheSection(<MyOrganizationLogoSection account={myAccountToChange} />)

    await user.upload(theFileInput(), aPng())

    await vi.waitFor(() => expect(theApi).toHaveBeenCalled())
    expect(await theFileSent()).toEqual({
      path: '/api/me/organization/logo',
      method: 'POST',
      size: aPng().size,
    })
    await waitFor(() => expect(myAccountKept()).toEqual(myAccountToChange))
  })

  it('change my name where my account’s link points', async () => {
    theApi.mockResolvedValue(Response.json(myAccountToChange))
    const user = renderTheSection(<NameSection account={myAccountToChange} />)

    await user.click(screen.getByRole('button', { name: 'Ajouter le prénom' }))
    await user.type(screen.getByLabelText(/^Prénom/), 'Ada')
    await user.type(screen.getByLabelText(/^Nom/), 'Lovelace')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await vi.waitFor(() => expect(theApi).toHaveBeenCalled())
    expect(await sent()).toEqual({
      path: '/api/me/name',
      method: 'PATCH',
      body: { firstName: 'Ada', lastName: 'Lovelace' },
    })
    await waitFor(() => expect(myAccountKept()).toEqual(myAccountToChange))
  })

  it('change my contact details where my account’s link points, my email as it is', async () => {
    theApi.mockResolvedValue(Response.json(myAccountToChange))
    const user = renderTheSection(<ContactDetailsSection account={myAccountWithMyEmail} />)

    await user.click(screen.getByRole('button', { name: 'Ajouter un téléphone' }))
    expect(screen.queryByLabelText(/^E-mail/)).not.toBeInTheDocument()
    await user.type(screen.getByLabelText(/^Téléphone/), '0388000042')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await vi.waitFor(() => expect(theApi).toHaveBeenCalled())
    expect(await sent()).toEqual({
      path: '/api/me/contact-details',
      method: 'PATCH',
      body: { email: 'ada@solean-it.test', phoneNumber: '0388000042', language: null, links: [] },
    })
    await waitFor(() => expect(myAccountKept()).toEqual(myAccountToChange))
  })

  it('revise my organization’s identity where my account’s link points', async () => {
    theApi.mockResolvedValue(Response.json(myAccountToChange))
    const user = renderTheSection(<MyOrganizationIdentitySection account={myAccountToChange} />)

    await user.click(screen.getByRole('button', { name: 'Ajouter la raison sociale' }))
    await user.type(screen.getByLabelText(/^Raison sociale/), 'SO-LEAN')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await vi.waitFor(() => expect(theApi).toHaveBeenCalled())
    expect(await sent()).toEqual({
      path: '/api/me/organization/legal-identity',
      method: 'PATCH',
      body: { corporateName: 'SO-LEAN', form: null, type: null },
    })
    await waitFor(() => expect(myAccountKept()).toEqual(myAccountToChange))
  })

  it('relocate my organization where my account’s link points', async () => {
    theApi.mockResolvedValue(Response.json(myAccountToChange))
    const user = renderTheSection(<MyOrganizationAddressSection account={myAccountToChange} />)

    await user.click(screen.getByRole('button', { name: 'Ajouter une adresse' }))
    await user.type(screen.getByLabelText(/^Rue/), '1 rue de la Paix')
    await user.type(screen.getByLabelText(/^Code postal/), '75002')
    await user.type(screen.getByLabelText(/^Ville/), 'Paris')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await vi.waitFor(() => expect(theApi).toHaveBeenCalled())
    expect(await sent()).toEqual({
      path: '/api/me/organization/address',
      method: 'PATCH',
      body: { street: '1 rue de la Paix', postalCode: '75002', city: 'Paris', country: null },
    })
    await waitFor(() => expect(myAccountKept()).toEqual(myAccountToChange))
  })

  it('change my login email where my sign-in’s link points', async () => {
    theApi.mockResolvedValue(Response.json({ ...mySignIn, loginEmail: 'ada@lovelace.test' }))
    const user = renderMyLoginEmail()

    await user.click(screen.getByRole('button', { name: /^Modifier\s:\sE-mail de connexion$/ }))
    await user.clear(screen.getByLabelText(/^E-mail de connexion/))
    await user.type(screen.getByLabelText(/^E-mail de connexion/), 'ada@lovelace.test')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await vi.waitFor(() => expect(theApi).toHaveBeenCalled())
    expect(await sent()).toEqual({
      path: '/api/me/sign-in/login-email',
      method: 'PATCH',
      body: { email: 'ada@lovelace.test' },
    })
  })
})

const SOLEAN_LOGO = {
  url: 'https://static.test/solean.png',
  smallUrl: 'https://static.test/small/solean.png',
  mediumUrl: 'https://static.test/medium/solean.png',
}

/** My account with my organization's logo, which I may change and remove. */
const myAccountWithALogo: Account = {
  ...myAccountToChange,
  organization: {
    ...myAccountToChange.organization,
    legalIdentity: { corporateName: 'SOLEAN IT', form: null },
    logo: SOLEAN_LOGO,
  },
  _links: {
    ...myAccountToChange._links,
    removeMyOrganizationLogo: { href: '/api/me/organization/logo', method: 'DELETE' },
  },
}

const myAccountWithoutALogo: Account = {
  ...myAccountToChange,
  organization: {
    ...myAccountToChange.organization,
    legalIdentity: { corporateName: 'SOLEAN IT', form: null },
  },
}

function renderMyOrganizationLogo(account: Account) {
  theCache = new QueryClient()
  render(
    <QueryClientProvider client={theCache}>
      <MyOrganizationLogoSection account={account} />
      <Toaster />
    </QueryClientProvider>,
  )
  return userEvent.setup({
    advanceTimers: (delay) => {
      if (vi.isFakeTimers()) {
        vi.advanceTimersByTime(delay)
      }
    },
  })
}

describe('my organization’s logo removal', () => {
  afterEach(() => vi.useRealTimers())

  it('removes the logo where my account’s link points, once its toast no longer takes it back', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    theApi.mockResolvedValue(Response.json(myAccountWithoutALogo))
    const user = renderMyOrganizationLogo(myAccountWithALogo)

    await user.click(screen.getByRole('button', { name: 'Retirer le logo' }))
    expect(await screen.findByText('Logo retiré')).toBeInTheDocument()
    expect(theApi).not.toHaveBeenCalled()
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    await vi.waitFor(() => expect(theApi).toHaveBeenCalled())
    expect({ path: new URL(theRequestSent().url).pathname, method: theRequestSent().method }).toEqual({
      path: '/api/me/organization/logo',
      method: 'DELETE',
    })
    await waitFor(() => expect(myAccountKept()).toEqual(myAccountWithoutALogo))
  })

  it('shows my organization’s initials while the toast may take the removal back, and the logo again on « Annuler »', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    const user = renderMyOrganizationLogo(myAccountWithALogo)

    await user.click(screen.getByRole('button', { name: 'Retirer le logo' }))
    expect(screen.queryByRole('img', { name: 'SOLEAN IT' })).not.toBeInTheDocument()
    expect(screen.getByText('SI')).toBeInTheDocument()
    const toast = (await screen.findByText('Logo retiré')).closest('li') as HTMLElement
    await user.click(within(toast).getByRole('button', { name: 'Annuler' }))
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    expect(theApi).not.toHaveBeenCalled()
    expect(screen.getByRole('img', { name: 'SOLEAN IT' })).toHaveAttribute('src', SOLEAN_LOGO.mediumUrl)
  })

  it('shows the logo again when the API refuses its removal', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    theApi.mockResolvedValue(
      Response.json(
        {
          title: 'Conflict',
          status: 409,
          detail: 'There is no logo to remove',
          reason: 'noLogoToRemove',
          violations: [],
        },
        { status: 409, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )
    const user = renderMyOrganizationLogo(myAccountWithALogo)

    await user.click(screen.getByRole('button', { name: 'Retirer le logo' }))
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    await vi.waitFor(() => expect(theApi).toHaveBeenCalled())
    expect(await screen.findByRole('img', { name: 'SOLEAN IT' })).toHaveAttribute(
      'src',
      SOLEAN_LOGO.mediumUrl,
    )
  })

  it('offers no second « Retirer le logo » while the toast may take the removal back', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    const user = renderMyOrganizationLogo(myAccountWithALogo)

    await user.click(screen.getByRole('button', { name: 'Retirer le logo' }))

    expect(await screen.findByText('Logo retiré')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Retirer le logo' })).not.toBeInTheDocument()
  })

  it('disables « Changer le logo » while the removal is sent', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    theApi.mockReturnValue(new Promise<Response>(() => {}))
    const user = renderMyOrganizationLogo(myAccountWithALogo)

    await user.click(screen.getByRole('button', { name: 'Retirer le logo' }))
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    await vi.waitFor(() => expect(theApi).toHaveBeenCalled())
    await waitFor(() => expect(screen.getByRole('button', { name: 'Changer le logo' })).toBeDisabled())
  })

  it('offers no « Retirer le logo » when my account does not offer to remove it', () => {
    renderMyOrganizationLogo({ ...myAccountWithALogo, _links: myAccountToChange._links })

    expect(screen.getByRole('img', { name: 'SOLEAN IT' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Retirer le logo' })).not.toBeInTheDocument()
  })
})
