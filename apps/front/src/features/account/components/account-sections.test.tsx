import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { type ReactNode, Suspense } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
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
      ['E-mail', 'Ajouter un e-mail'],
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
    ['Ajouter un e-mail', /^E-mail/, <ContactDetailsSection key="details" account={myNewAccount} />],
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

  it('change my contact details where my account’s link points', async () => {
    theApi.mockResolvedValue(Response.json(myAccountToChange))
    const user = renderTheSection(<ContactDetailsSection account={myAccountToChange} />)

    await user.click(screen.getByRole('button', { name: 'Ajouter un e-mail' }))
    await user.type(screen.getByLabelText(/^E-mail/), 'ada@solean-it.test')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await vi.waitFor(() => expect(theApi).toHaveBeenCalled())
    expect(await sent()).toEqual({
      path: '/api/me/contact-details',
      method: 'PATCH',
      body: { email: 'ada@solean-it.test', phoneNumber: null, language: null, links: [] },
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
