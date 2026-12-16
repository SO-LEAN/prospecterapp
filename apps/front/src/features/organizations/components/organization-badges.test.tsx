import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { OrganizationBadges } from './organization-badges'

const identity = { corporateName: 'ACME', form: 'SAS', type: 'ESN', siret: null }

describe('OrganizationBadges', () => {
  it('shows its legal form and its type', () => {
    render(
      <OrganizationBadges
        organization={{ legalIdentity: identity, createdByAnAI: false, temperature: 'none' }}
      />,
    )

    expect(screen.getByText('SAS')).toBeInTheDocument()
    expect(screen.getByText('ESN')).toBeInTheDocument()
  })

  it('badges an organization an AI started prospecting, without naming the AI', () => {
    render(
      <OrganizationBadges
        organization={{ legalIdentity: identity, createdByAnAI: true, temperature: 'none' }}
      />,
    )

    expect(screen.getByTitle('Créé par une IA')).toHaveTextContent('IA')
  })

  it('does not badge an organization started by hand', () => {
    render(
      <OrganizationBadges
        organization={{ legalIdentity: identity, createdByAnAI: false, temperature: 'none' }}
      />,
    )

    expect(screen.queryByTitle('Créé par une IA')).not.toBeInTheDocument()
  })

  it('shows how warm the relation is, by a dot and its label', () => {
    render(
      <OrganizationBadges
        organization={{ legalIdentity: identity, createdByAnAI: false, temperature: 'mild' }}
      />,
    )

    expect(screen.getByText('Tiède')).toBeInTheDocument()
  })
})
