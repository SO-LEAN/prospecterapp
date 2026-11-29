import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { ReactNode } from 'react'
import { describe, expect, it } from 'vitest'
import { expectEachLabelBesideItsInvitation } from '@/test/details'
import type { Account } from '../mutations'
import {
  ContactDetailsSection,
  MyOrganizationAddressSection,
  MyOrganizationIdentitySection,
  NameSection,
} from './account-sections'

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

function renderTheSection(section: ReactNode) {
  render(<QueryClientProvider client={new QueryClient()}>{section}</QueryClientProvider>)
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
})
